<?php

namespace Shetabit\Multipay\Tests\Drivers;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Drivers\TorobPay\TorobPay;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Tests\Support\StubServer;
use Shetabit\Multipay\Constants\IranCurrency;

/**
 * The driver fetches a jwt token while it is being constructed, so it is pointed
 * at the stub http server.
 */
class TorobPayTest extends DriverTestCase
{
    private StubServer $server;

    protected function setUp() : void
    {
        parent::setUp();

        $this->server = $this->stubServer();
    }

    protected function driverName() : string
    {
        return 'torobpay';
    }

    protected function driverClass() : string
    {
        return TorobPay::class;
    }

    protected function settings(array $overrides = []) : array
    {
        return parent::settings(array_merge(['api_url' => rtrim($this->server->url(), '/')], $overrides));
    }

    public function testItFetchesAJwtTokenWhileItIsBeingConstructed(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'jwt-token'])]);

        $this->driver(['client_id' => 'the-client', 'client_secret' => 'the-secret']);

        $requests = $this->server->requests();

        $this->assertCount(1, $requests);
        $this->assertSame('/api/online/v1/oauth/token', $requests[0]['uri']);
        $this->assertSame(
            'Basic '.base64_encode('the-client:the-secret'),
            $requests[0]['headers']['authorization']
        );
    }

    public function testPurchaseReturnsThePaymentTokenOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://cpg.torobpay.com/pay',
                ],
            ]),
        ]);

        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);

        $transactionId = $driver->detail('mobile', '09120000000')->amount(1000)->purchase();

        $this->assertSame('payment-token-1', $transactionId);
        $this->assertSame('payment-token-1', $driver->getInvoice()->getTransactionId());

        $request = $this->server->requests()[1];
        $body = json_decode($request['body'], true);

        $this->assertSame('/api/online/payment/v1/token', $request['uri']);
        $this->assertSame('Bearer jwt-token', $request['headers']['authorization']);
        $this->assertSame(10000, $body['amount']);
        $this->assertSame('ONLINE_CREDIT', $body['paymentMethodTypeDto']);
        $this->assertSame('09120000000', $body['mobile']);
        $this->assertSame($this->settings()['callbackUrl'], $body['returnURL']);
    }

    public function testPurchaseSendsTheCartOfTheInvoice(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'response' => ['paymentToken' => 'payment-token-1', 'paymentPageUrl' => 'https://cpg.torobpay.com'],
            ]),
        ]);

        $this->driver()
            ->detail([
                'tax_amount' => 90,
                'shipping_amount' => 50,
                'is_tax_included' => true,
                'cartItems' => [
                    ['id' => 1, 'name' => 'a product', 'count' => 2, 'amount' => 500, 'category' => 'books'],
                ],
            ])
            ->amount(1000)
            ->purchase();

        $cart = json_decode($this->server->requests()[1]['body'], true)['cartList'][0];

        $this->assertSame(1000, $cart['totalAmount']);
        $this->assertSame(90, $cart['tax_amount']);
        $this->assertSame(50, $cart['shipping_amount']);
        $this->assertTrue($cart['is_tax_included']);
        $this->assertSame(
            ['id' => '1', 'name' => 'a product', 'count' => 2, 'amount' => 500, 'category' => 'books'],
            $cart['cartItems'][0]
        );
    }

    public function testPurchaseFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['result' => ['message' => 'the amount is not valid']], 400),
        ]);

        $driver = $this->driver();

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('the amount is not valid');

        $driver->amount(1000)->purchase();
    }

    public function testPayRedirectsToThePaymentPageOfThePurchase(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://cpg.torobpay.com/pay',
                ],
            ]),
        ]);

        $driver = $this->driver();
        $driver->amount(1000)->purchase();

        $form = $driver->pay();

        $this->assertSame('https://cpg.torobpay.com/pay', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame(['payment_token' => 'payment-token-1'], $form->getInputs());
    }

    public function testVerifyReturnsAReceipt(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => ['transactionId' => 'transaction-1'],
            ]),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $receipt = $driver->verify();

        $this->assertSame('torobpay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());
        $this->assertTrue($receipt->getDetail('successful'));

        $request = $this->server->requests()[1];

        $this->assertSame('/api/online/payment/v1/verify', $request['uri']);
        $this->assertSame('payment-token-1', json_decode($request['body'], true)['paymentToken']);
    }

    public function testVerifyFallsBackToTheTransactionIdOfTheCallback(): void
    {
        $this->fakeRequest(['transactionId' => 'payment-token-from-callback']);

        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $this->driver()->verify();

        $body = json_decode($this->server->requests()[1]['body'], true);

        $this->assertSame('payment-token-from-callback', $body['paymentToken']);
    }

    public function testVerifyFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => false, 'error' => ['message' => 'the token is not valid']]),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('the token is not valid');

        $driver->verify();
    }

    #[DataProvider('operations')]
    public function testAnOperationSendsThePaymentTokenToTheGateway(string $operation, string $uri): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $receipt = $this->driver([], (new Invoice)->transactionId('payment-token-1'))->{$operation}();

        $this->assertSame('torobpay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());

        $request = $this->server->requests()[1];

        $this->assertSame('POST', $request['method']);
        $this->assertSame($uri, $request['uri']);
        $this->assertSame(['paymentToken' => 'payment-token-1'], json_decode($request['body'], true));
        $this->assertSame('Bearer jwt-token', $request['headers']['authorization']);
    }

    #[DataProvider('operationNames')]
    public function testAnOperationFailsWithTheMessageOfTheGateway(string $operation): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => false, 'error' => ['message' => 'not allowed']]),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('not allowed');

        $driver->{$operation}();
    }

    #[DataProvider('operationNames')]
    public function testAnOperationNeedsThePaymentToken(string $operation): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'jwt-token'])]);

        $driver = $this->driver();

        try {
            $driver->{$operation}();

            $this->fail('The operation did not need the payment token.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('The transaction id of the payment is missing.', $exception->getMessage());
            $this->assertCount(1, $this->server->requests());
        }
    }

    public static function operations(): array
    {
        return [
            'reverse' => ['reverse', '/api/online/payment/v1/revert'],
            'cancel' => ['cancel', '/api/online/payment/v1/cancel'],
        ];
    }

    public static function operationNames(): array
    {
        return array_map(fn (array $operation) => [$operation[0]], self::operations());
    }

    #[DataProvider('statuses')]
    public function testInquiryNormalizesTheStatusOfThePayment(string $status, PaymentStatus $expected): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => true, 'response' => ['status' => $status]]),
        ]);

        $inquiry = $this->driver([], (new Invoice)->transactionId('payment-token-1'))->inquiry();

        $this->assertSame('torobpay', $inquiry->getDriver());
        $this->assertSame($expected, $inquiry->getStatus());
        $this->assertSame($status, $inquiry->getDetail('status'));
    }

    public function testAnOperationFailsWhenTheGatewayCannotBeReached(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'jwt-token'])]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [new ConnectException('timed out', new Request('GET', 'status'))]);

        try {
            $driver->inquiry();
            $this->fail('The inquiry did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertInstanceOf(ConnectException::class, $exception->getPrevious());
        }
    }

    public static function statuses(): array
    {
        return [
            'pending' => ['PENDING', PaymentStatus::PENDING],
            'verified' => ['VERIFY', PaymentStatus::VERIFIED],
            'settled' => ['SETTLE', PaymentStatus::SETTLED],
            'reverted' => ['REVERT', PaymentStatus::REVERSED],
            'canceled' => ['CANCEL', PaymentStatus::CANCELED],
            'unknown' => ['SOMETHING-NEW', PaymentStatus::UNKNOWN],
        ];
    }

    public function testInquiryEncodesThePaymentTokenIntoTheQuery(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => true, 'response' => ['status' => 'PENDING']]),
        ]);

        $this->driver([], (new Invoice)->transactionId('token+with/special&chars'))->inquiry();

        $request = $this->server->requests()[1];

        $this->assertSame('GET', $request['method']);
        $this->assertSame(
            '/api/online/payment/v1/status?paymentToken=token%2Bwith%2Fspecial%26chars',
            $request['uri']
        );
    }

    public function testInquiryFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'jwt-token']),
            $this->stubResponse(['successful' => false, 'error' => ['message' => 'unknown token']], 404),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('unknown token');
        $this->expectExceptionCode(404);

        $driver->inquiry();
    }
}
