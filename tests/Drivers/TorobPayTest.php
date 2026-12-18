<?php

namespace Shetabit\Multipay\Tests\Drivers;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Drivers\TorobPay\TorobPay;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Constants\IranCurrency;

/**
 * The driver fetches a jwt token on its first request, so the answer with the
 * token comes first in the queue of the responses.
 */
class TorobPayTest extends DriverTestCase
{
    protected function driverName() : string
    {
        return 'torobpay';
    }

    protected function driverClass() : string
    {
        return TorobPay::class;
    }

    public function testItDoesNotTalkToTheGatewayWhileItIsBeingConstructed(): void
    {
        $server = $this->stubServer();

        $this->driver(['api_url' => rtrim($server->url(), '/')]);

        $this->assertSame([], $server->requests());
    }

    public function testItFetchesAJwtTokenOnTheFirstRequest(): void
    {
        $driver = $this->driver(
            ['client_id' => 'the-client', 'client_secret' => 'the-secret'],
            new Invoice()->transactionId('payment-token-1')
        );
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $driver->verify();

        $this->assertRequestedUrl($this->settings()['api_url'].'/api/online/v1/oauth/token');
        $this->assertSame(
            'Basic '.base64_encode('the-client:the-secret'),
            $this->request()->getHeaderLine('Authorization')
        );
        $this->assertSame('Bearer jwt-token', $this->request(1)->getHeaderLine('Authorization'));
    }

    public function testItFetchesTheJwtTokenOnlyOnce(): void
    {
        $driver = $this->driver([], new Invoice()->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
            $this->jsonResponse(['successful' => true, 'response' => ['status' => 'VERIFY']]),
        ]);

        $driver->verify();
        $driver->inquiry();

        $this->assertSame(3, $this->requestCount());
        $this->assertSame('Bearer jwt-token', $this->request(1)->getHeaderLine('Authorization'));
        $this->assertSame('Bearer jwt-token', $this->request(2)->getHeaderLine('Authorization'));
    }

    #[DataProvider('stages')]
    public function testItFailsWhenTheCredentialsAreWrong(string $stage, string $exception): void
    {
        $driver = $this->driver([], new Invoice()->amount(1000)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [$this->jsonResponse(['error' => 'unauthorized'], 401)]);

        try {
            $driver->{$stage}();

            $this->fail("The $stage did not fail.");
        } catch (PurchaseFailedException|InvalidPaymentException $failure) {
            $this->assertInstanceOf($exception, $failure);
            $this->assertSame('خطا نام کاربری یا رمز عبور شما اشتباه می‌باشد.', $failure->getMessage());
            $this->assertSame(1, $this->requestCount());
        }
    }

    #[DataProvider('stages')]
    public function testItFailsWhenTheGatewayCannotBeReachedToAuthenticate(string $stage, string $exception): void
    {
        $driver = $this->driver([], new Invoice()->amount(1000)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [new ConnectException('timed out', new Request('POST', 'oauth'))]);

        try {
            $driver->{$stage}();

            $this->fail("The $stage did not fail.");
        } catch (PurchaseFailedException|InvalidPaymentException $failure) {
            $this->assertInstanceOf($exception, $failure);
            $this->assertSame('خطا در هنگام احراز هویت.', $failure->getMessage());
            $this->assertInstanceOf(ConnectException::class, $failure->getPrevious());
            $this->assertSame(1, $this->requestCount());
        }
    }

    /**
     * The stages that talk to the gateway, with the exception each of them fails with.
     */
    public static function stages(): array
    {
        return [
            'purchase' => ['purchase', PurchaseFailedException::class],
            'verify' => ['verify', InvalidPaymentException::class],
            'inquiry' => ['inquiry', InvalidPaymentException::class],
            'reverse' => ['reverse', InvalidPaymentException::class],
            'cancel' => ['cancel', InvalidPaymentException::class],
        ];
    }

    public function testPurchaseReturnsThePaymentTokenOfTheGateway(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse([
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://cpg.torobpay.com/pay',
                ],
            ]),
        ]);

        $transactionId = $driver->detail('mobile', '09120000000')->amount(1000)->purchase();

        $this->assertSame('payment-token-1', $transactionId);
        $this->assertSame('payment-token-1', $driver->getInvoice()->getTransactionId());

        $body = $this->requestJson(1);

        $this->assertRequestedUrl($this->settings()['api_url'].'/api/online/payment/v1/token', 1);
        $this->assertSame('Bearer jwt-token', $this->request(1)->getHeaderLine('Authorization'));
        $this->assertSame(10000, $body['amount']);
        $this->assertSame('ONLINE_CREDIT', $body['paymentMethodTypeDto']);
        $this->assertSame('09120000000', $body['mobile']);
        $this->assertSame($this->settings()['callbackUrl'], $body['returnURL']);
    }

    public function testPurchaseSendsTheCartOfTheInvoice(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse([
                'response' => ['paymentToken' => 'payment-token-1', 'paymentPageUrl' => 'https://cpg.torobpay.com'],
            ]),
        ]);

        $driver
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

        $cart = $this->requestJson(1)['cartList'][0];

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
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['result' => ['message' => 'the amount is not valid']], 400),
        ]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('the amount is not valid');

        $driver->amount(1000)->purchase();
    }

    public function testPayRedirectsToThePaymentPageOfThePurchase(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse([
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://cpg.torobpay.com/pay',
                ],
            ]),
        ]);

        $driver->amount(1000)->purchase();

        $form = $driver->pay();

        $this->assertSame('https://cpg.torobpay.com/pay', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame(['payment_token' => 'payment-token-1'], $form->getInputs());
    }

    public function testVerifyReturnsAReceipt(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['transactionId' => 'transaction-1'],
            ]),
        ]);

        $receipt = $driver->verify();

        $this->assertSame('torobpay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());
        $this->assertTrue($receipt->getDetail('successful'));

        $this->assertRequestedUrl($this->settings()['api_url'].'/api/online/payment/v1/verify', 1);
        $this->assertSame('payment-token-1', $this->requestJson(1)['paymentToken']);
    }

    public function testVerifyFallsBackToTheTransactionIdOfTheCallback(): void
    {
        $this->fakeRequest(['transactionId' => 'payment-token-from-callback']);

        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $driver->verify();

        $this->assertSame('payment-token-from-callback', $this->requestJson(1)['paymentToken']);
    }

    public function testVerifyFailsWithTheMessageOfTheGateway(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => false, 'error' => ['message' => 'the token is not valid']]),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('the token is not valid');

        $driver->verify();
    }

    #[DataProvider('operations')]
    public function testAnOperationSendsThePaymentTokenToTheGateway(string $operation, string $uri): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $receipt = $driver->{$operation}();

        $this->assertSame('torobpay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());

        $this->assertSame('POST', $this->request(1)->getMethod());
        $this->assertRequestedUrl($this->settings()['api_url'].$uri, 1);
        $this->assertSame(['paymentToken' => 'payment-token-1'], $this->requestJson(1));
        $this->assertSame('Bearer jwt-token', $this->request(1)->getHeaderLine('Authorization'));
    }

    #[DataProvider('operationNames')]
    public function testAnOperationFailsWithTheMessageOfTheGateway(string $operation): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => false, 'error' => ['message' => 'not allowed']]),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('not allowed');

        $driver->{$operation}();
    }

    #[DataProvider('operationNames')]
    public function testAnOperationNeedsThePaymentToken(string $operation): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        try {
            $driver->{$operation}();

            $this->fail('The operation did not need the payment token.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('The transaction id of the payment is missing.', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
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
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['status' => $status]]),
        ]);

        $inquiry = $driver->inquiry();

        $this->assertSame('torobpay', $inquiry->getDriver());
        $this->assertSame($expected, $inquiry->getStatus());
        $this->assertSame($status, $inquiry->getDetail('status'));
    }

    public function testAnOperationFailsWhenTheGatewayCannotBeReached(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            new ConnectException('timed out', new Request('GET', 'status')),
        ]);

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
        $driver = $this->driver([], (new Invoice)->transactionId('token+with/special&chars'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => true, 'response' => ['status' => 'PENDING']]),
        ]);

        $driver->inquiry();

        $this->assertSame('GET', $this->request(1)->getMethod());
        $this->assertRequestedUrl(
            $this->settings()['api_url'].'/api/online/payment/v1/status?paymentToken=token%2Bwith%2Fspecial%26chars',
            1
        );
    }

    public function testInquiryFailsWithTheMessageOfTheGateway(): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            $this->tokenResponse(),
            $this->jsonResponse(['successful' => false, 'error' => ['message' => 'unknown token']], 404),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('unknown token');
        $this->expectExceptionCode(404);

        $driver->inquiry();
    }

    /**
     * The answer of the gateway with the jwt token.
     */
    private function tokenResponse(): Response
    {
        return $this->jsonResponse(['access_token' => 'jwt-token']);
    }
}
