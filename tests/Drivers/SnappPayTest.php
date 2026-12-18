<?php

namespace Shetabit\Multipay\Tests\Drivers;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Drivers\SnappPay\SnappPay;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Exceptions\TimeoutException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Tests\Support\StubServer;
use Shetabit\Multipay\Constants\IranCurrency;

/**
 * Like the digipay driver, snapp pay authenticates itself while it is being
 * constructed, so it is pointed at the stub http server.
 */
class SnappPayTest extends DriverTestCase
{
    private StubServer $server;

    protected function setUp() : void
    {
        parent::setUp();

        $this->server = $this->stubServer();
    }

    protected function driverName() : string
    {
        return 'snapppay';
    }

    protected function driverClass() : string
    {
        return SnappPay::class;
    }

    protected function settings(array $overrides = []) : array
    {
        return parent::settings(array_merge(['apiPaymentUrl' => rtrim($this->server->url(), '/')], $overrides));
    }

    public function testItAuthenticatesWhileItIsBeingConstructed(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $this->driver(['client_id' => 'the-client', 'client_secret' => 'the-secret', 'username' => 'the-user']);

        $requests = $this->server->requests();

        $this->assertCount(1, $requests);
        $this->assertSame('/api/online/v1/oauth/token', $requests[0]['uri']);
        $this->assertSame(
            'Basic '.base64_encode('the-client:the-secret'),
            $requests[0]['headers']['authorization']
        );
        $this->assertStringContainsString('grant_type=password', $requests[0]['body']);
        $this->assertStringContainsString('username=the-user', $requests[0]['body']);
    }

    public function testItFailsWhenTheAuthenticationIsRefused(): void
    {
        $this->server->queue([$this->stubResponse(['error' => 'unauthorized'], 401)]);

        $this->expectException(PurchaseFailedException::class);

        $this->driver();
    }

    public function testPurchaseReturnsThePaymentTokenOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://snapppay.ir/pay?token=payment-token-1',
                ],
            ]),
        ]);

        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);

        $transactionId = $driver
            ->detail([
                'mobile' => '09120000000',
                'cartList' => [['shippingAmount' => 100, 'totalAmount' => 1000, 'cartItems' => []]],
            ])
            ->amount(1000)
            ->purchase();

        $this->assertSame('payment-token-1', $transactionId);
        $this->assertSame('payment-token-1', $driver->getInvoice()->getTransactionId());

        $request = $this->server->requests()[1];
        $body = json_decode($request['body'], true);

        $this->assertSame('/api/online/payment/v1/token', $request['uri']);
        $this->assertSame('Bearer oauth-token', $request['headers']['authorization']);
        $this->assertSame(10000, $body['amount']);
        $this->assertSame('+989120000000', $body['mobile']);
        $this->assertSame('INSTALLMENT', $body['paymentMethodTypeDto']);
        $this->assertSame($this->settings()['callbackUrl'], $body['returnURL']);
        $this->assertSame(1000, $body['cartList'][0]['shippingAmount']);
    }

    public function testPurchaseSendsTheUuidOfTheInvoiceAsItsTransactionId(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => ['paymentToken' => 'payment-token-1', 'paymentPageUrl' => 'https://snapppay.ir/pay'],
            ]),
        ]);

        $driver = $this->driver([], (new Invoice)->uuid(1234));
        $driver
            ->detail(['mobile' => '09120000000', 'cartList' => [['totalAmount' => 1000, 'cartItems' => []]]])
            ->amount(1000)
            ->purchase();

        $this->assertSame('1234', json_decode($this->server->requests()[1]['body'], true)['transactionId']);
        $this->assertSame(1234, $driver->getInvoice()->getUuid());
    }

    public function testPurchaseSendsTheOptionalAmountsOfTheInvoice(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => ['paymentToken' => 'payment-token-1', 'paymentPageUrl' => 'https://snapppay.ir/pay'],
            ]),
        ]);

        $this->driver(['currency' => IranCurrency::TOMAN])
            ->detail([
                'mobile' => '09120000000',
                'cartList' => [['totalAmount' => 1000, 'cartItems' => []]],
                'discountAmount' => 50,
                'externalSourceAmount' => 20,
            ])
            ->amount(1000)
            ->purchase();

        $body = json_decode($this->server->requests()[1]['body'], true);

        $this->assertSame(500, $body['discountAmount']);
        $this->assertSame(200, $body['externalSourceAmount']);
    }

    public function testPurchaseNeedsACartList(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver();

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('"cartList" is required for this driver');

        $driver->detail('mobile', '09120000000')->amount(1000)->purchase();
    }

    public function testPurchaseFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['successful' => false, 'errorData' => ['message' => 'the amount is too low']]),
        ]);

        $driver = $this->driver();

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('the amount is too low');

        $driver
            ->detail(['mobile' => '09120000000', 'cartList' => [['totalAmount' => 1000, 'cartItems' => []]]])
            ->amount(1000)
            ->purchase();
    }

    public function testPayRedirectsToThePaymentPageOfThePurchase(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://snapppay.ir/pay?token=payment-token-1',
                ],
            ]),
        ]);

        $driver = $this->driver();
        $driver
            ->detail(['mobile' => '09120000000', 'cartList' => [['totalAmount' => 1000, 'cartItems' => []]]])
            ->amount(1000)
            ->purchase();

        $form = $driver->pay();

        $this->assertSame('https://snapppay.ir/pay?token=payment-token-1', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame(['token' => 'payment-token-1'], $form->getInputs());
    }

    public function testPayRedirectsToAPaymentPageWithoutAQueryString(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => [
                    'paymentToken' => 'payment-token-1',
                    'paymentPageUrl' => 'https://snapppay.ir/pay/payment-token-1',
                ],
            ]),
        ]);

        $driver = $this->driver();
        $driver
            ->detail(['mobile' => '09120000000', 'cartList' => [['totalAmount' => 1000, 'cartItems' => []]]])
            ->amount(1000)
            ->purchase();

        $form = $driver->pay();

        $this->assertSame('https://snapppay.ir/pay/payment-token-1', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame([], $form->getInputs());
    }

    public function testVerifyReturnsAReceipt(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => ['transactionId' => 'transaction-1', 'amount' => 10000],
            ]),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $receipt = $driver->verify();

        $this->assertSame('snapppay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());
        $this->assertSame(10000, $receipt->getDetail('amount'));

        $request = $this->server->requests()[1];

        $this->assertSame('/api/online/payment/v1/verify', $request['uri']);
        $this->assertSame('payment-token-1', json_decode($request['body'], true)['paymentToken']);
    }

    public function testVerifyFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['successful' => false, 'errorData' => ['message' => 'the token is not valid']]),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('the token is not valid');

        $driver->verify();
    }

    public function testVerifyAsksForTheStatusWhenTheGatewayDoesNotAnswer(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            new ConnectException('timed out', new Request('POST', 'verify')),
            $this->jsonResponse([
                'successful' => true,
                'response' => ['status' => 'VERIFY', 'transactionId' => 'transaction-1', 'amount' => 10000],
            ]),
        ]);

        $receipt = $driver->verify();

        $this->assertSame('transaction-1', $receipt->getReferenceId());
        $this->assertSame(10000, $receipt->getDetail('amount'));
        $this->assertStringEndsWith('/api/online/payment/v1/status?paymentToken=payment-token-1', $this->requestUrl(1));
    }

    #[DataProvider('timeoutExceptions')]
    public function testVerifyTimesOutWhenThePaymentWasNotVerified(string $exception): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            new ConnectException('timed out', new Request('POST', 'verify')),
            $this->jsonResponse(['successful' => true, 'response' => ['status' => 'PENDING']]),
        ]);

        $this->expectException($exception);

        $driver->verify();
    }

    public static function timeoutExceptions(): array
    {
        return [
            'its own exception' => [TimeoutException::class],
            'an invalid payment, which the documented handler catches' => [InvalidPaymentException::class],
        ];
    }

    public function testVerifyTimesOutWhenTheStatusOfThePaymentCannotBeAsked(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [
            new ConnectException('timed out', new Request('POST', 'verify')),
            $this->jsonResponse(['successful' => false, 'errorData' => ['message' => 'unavailable']], 500),
        ]);

        $this->expectException(TimeoutException::class);

        $driver->verify();
    }

    public function testAnOperationFailsWhenTheGatewayCannotBeReached(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));
        $this->fakeHttp($driver, [new ConnectException('timed out', new Request('GET', 'status'))]);

        try {
            $driver->inquiry();
            $this->fail('The inquiry did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertInstanceOf(ConnectException::class, $exception->getPrevious());
        }
    }

    public function testCheckEligibilityTellsWhetherTheAmountCanBePaidInInstallments(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => ['eligible' => true, 'title_message' => 'in 4 parts', 'description' => 'no interest'],
            ]),
        ]);

        $eligibility = $this->driver([], (new Invoice)->amount(1000))->checkEligibility();

        $this->assertSame('snapppay', $eligibility->getDriver());
        $this->assertTrue($eligibility->isEligible());
        $this->assertSame('in 4 parts', $eligibility->getTitle());
        $this->assertSame('no interest', $eligibility->getDescription());
        $this->assertSame('in 4 parts', $eligibility->getDetail('title_message'));

        $request = $this->server->requests()[1];

        $this->assertSame('GET', $request['method']);
        $this->assertSame('/api/online/offer/v1/eligible?amount=10000', $request['uri']);
        $this->assertSame('Bearer oauth-token', $request['headers']['authorization']);
    }

    public function testCheckEligibilityReadsTheTitleOfTheCurrentApi(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => ['eligible' => false, 'titleMessage' => 'not now'],
            ]),
        ]);

        $eligibility = $this->driver([], (new Invoice)->amount(1000))->checkEligibility();

        $this->assertFalse($eligibility->isEligible());
        $this->assertSame('not now', $eligibility->getTitle());
        $this->assertNull($eligibility->getDescription());
    }

    public function testCheckEligibilityFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['successful' => false, 'errorData' => ['message' => 'amount is too low']]),
        ]);

        $driver = $this->driver([], (new Invoice)->amount(1000));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('amount is too low');

        $driver->checkEligibility();
    }

    #[DataProvider('operations')]
    public function testAnOperationSendsThePaymentTokenToTheGateway(string $operation, string $uri): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $receipt = $this->driver([], (new Invoice)->transactionId('payment-token-1'))->{$operation}();

        $this->assertSame('snapppay', $receipt->getDriver());
        $this->assertSame('transaction-1', $receipt->getReferenceId());
        $this->assertSame(['transactionId' => 'transaction-1'], $receipt->getDetails());

        $request = $this->server->requests()[1];

        $this->assertSame('POST', $request['method']);
        $this->assertSame($uri, $request['uri']);
        $this->assertSame(['paymentToken' => 'payment-token-1'], json_decode($request['body'], true));
        $this->assertSame('Bearer oauth-token', $request['headers']['authorization']);
    }

    #[DataProvider('operationNames')]
    public function testAnOperationFailsWithTheMessageOfTheGateway(string $operation): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['successful' => false, 'errorData' => ['message' => 'not allowed']], 400),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1'));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('not allowed');
        $this->expectExceptionCode(400);

        $driver->{$operation}();
    }

    #[DataProvider('operationNames')]
    public function testAnOperationNeedsThePaymentToken(string $operation): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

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
            'settle' => ['settle', '/api/online/payment/v1/settle'],
            'reverse' => ['reverse', '/api/online/payment/v1/revert'],
            'cancel' => ['cancel', '/api/online/payment/v1/cancel'],
        ];
    }

    public static function operationNames(): array
    {
        return array_map(fn (array $operation) => [$operation[0]], self::operations());
    }

    public function testAnOperationFallsBackToThePaymentTokenAsTheReference(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['successful' => true, 'response' => []]),
        ]);

        $receipt = $this->driver([], (new Invoice)->transactionId('payment-token-1'))->settle();

        $this->assertSame('payment-token-1', $receipt->getReferenceId());
    }

    #[DataProvider('statuses')]
    public function testInquiryNormalizesTheStatusOfThePayment(string $status, PaymentStatus $expected): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse([
                'successful' => true,
                'response' => ['status' => $status, 'transactionId' => 'transaction-1', 'amount' => 10000],
            ]),
        ]);

        $inquiry = $this->driver([], (new Invoice)->transactionId('payment-token-1'))->inquiry();

        $this->assertSame('snapppay', $inquiry->getDriver());
        $this->assertSame($expected, $inquiry->getStatus());
        $this->assertSame('transaction-1', $inquiry->getDetail('transactionId'));

        $request = $this->server->requests()[1];

        $this->assertSame('GET', $request['method']);
        $this->assertSame('/api/online/payment/v1/status?paymentToken=payment-token-1', $request['uri']);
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

    public function testUpdateSendsTheChangedCartOfTheInvoice(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['successful' => true, 'response' => ['transactionId' => 'transaction-1']]),
        ]);

        $invoice = (new Invoice)
            ->transactionId('payment-token-1')
            ->amount(800)
            ->detail([
                'discountAmount' => 100,
                'cartList' => [['totalAmount' => 800, 'shippingAmount' => 50, 'cartItems' => []]],
            ]);

        $receipt = $this->driver([], $invoice)->update();

        $this->assertSame('transaction-1', $receipt->getReferenceId());

        $request = $this->server->requests()[1];
        $body = json_decode($request['body'], true);

        $this->assertSame('/api/online/payment/v1/update', $request['uri']);
        $this->assertSame('payment-token-1', $body['paymentToken']);
        $this->assertSame(8000, $body['amount']);
        $this->assertSame(1000, $body['discountAmount']);
        $this->assertSame('INSTALLMENT', $body['paymentMethodTypeDto']);
        $this->assertSame(8000, $body['cartList'][0]['totalAmount']);
    }

    public function testUpdateNeedsTheCartOfTheInvoice(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver([], (new Invoice)->transactionId('payment-token-1')->amount(800));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('"cartList" is required for this driver');

        $driver->update();
    }
}
