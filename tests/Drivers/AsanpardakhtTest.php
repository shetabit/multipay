<?php

namespace Shetabit\Multipay\Tests\Drivers;

use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Drivers\Asanpardakht\Asanpardakht;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Tests\Support\StubServer;
use Shetabit\Multipay\Constants\IranCurrency;

/**
 * The driver builds its http client inside the method that uses it, so it is
 * pointed at the stub http server by overwriting the base url of its rest api.
 */
class AsanpardakhtTest extends DriverTestCase
{
    private StubServer $server;

    protected function setUp() : void
    {
        parent::setUp();

        $this->server = $this->stubServer();
    }

    protected function driverName() : string
    {
        return 'asanpardakht';
    }

    protected function driverClass() : string
    {
        return Asanpardakht::class;
    }

    protected function settings(array $overrides = []) : array
    {
        return parent::settings(array_merge([
            'apiRestPaymentUrl' => $this->server->url(),
            'username' => 'the-user',
            'password' => 'the-password',
            'merchantConfigID' => '1234',
        ], $overrides));
    }

    public function testPurchaseAsksTheGatewayForATokenAndReturnsIt(): void
    {
        $this->server->queue([
            $this->stubResponse('2024-01-01 10:20:30'),
            $this->stubResponse('the-token'),
        ]);

        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);

        $this->assertSame('the-token', $driver->amount(1000)->purchase());
        $this->assertSame('the-token', $driver->getInvoice()->getTransactionId());

        $requests = $this->server->requests();

        $this->assertSame('/Time', $requests[0]['uri']);
        $this->assertSame('/Token', $requests[1]['uri']);
        $this->assertSame('the-user', $requests[1]['headers']['usr']);
        $this->assertSame('the-password', $requests[1]['headers']['pwd']);

        $body = json_decode($requests[1]['body'], true);

        $this->assertSame(1, $body['serviceTypeId']);
        $this->assertSame('1234', $body['merchantConfigurationId']);
        $this->assertSame(10000, $body['amountInRials']);
        $this->assertSame('2024-01-01 10:20:30', $body['localDate']);
        $this->assertStringContainsString('invoice=', $body['callbackURL']);
    }

    public function testPurchaseSendsTheUuidOfTheInvoiceAsTheLocalInvoiceId(): void
    {
        $this->server->queue([
            $this->stubResponse('2024-01-01 10:20:30'),
            $this->stubResponse('the-token'),
        ]);

        $driver = $this->driver([], (new Invoice)->uuid(3271625171));
        $driver->amount(1000)->purchase();

        $body = json_decode($this->server->requests()[1]['body'], true);

        $this->assertSame(3271625171, $body['localInvoiceId']);
        $this->assertStringEndsWith('invoice=3271625171', $body['callbackURL']);
        $this->assertSame(3271625171, $driver->getInvoice()->getUuid());
    }

    public function testPurchaseKeepsAUuidThatIsNotANumber(): void
    {
        $this->server->queue([
            $this->stubResponse('2024-01-01 10:20:30'),
            $this->stubResponse('the-token'),
        ]);

        $driver = $this->driver([], (new Invoice)->uuid('order-1'));
        $driver->amount(1000)->purchase();

        $this->assertSame(533768010000024, json_decode($this->server->requests()[1]['body'], true)['localInvoiceId']);
        $this->assertSame('order-1', $driver->getInvoice()->getUuid());
    }

    public function testPurchaseFailsWhenTheGatewayRefusesTheRequest(): void
    {
        $this->server->queue([
            $this->stubResponse('2024-01-01 10:20:30'),
            $this->stubResponse(['message' => 'unauthorized'], 401),
        ]);

        $driver = $this->driver();

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('unauthorized. probably wrong or unsent header(s)');
        $this->expectExceptionCode(401);

        $driver->amount(1000)->purchase();
    }

    public function testPayPostsTheReferenceIdToTheGateway(): void
    {
        $invoice = (new Invoice)->transactionId('the-token');

        $form = $this->driver([], $invoice)->pay();

        $this->assertSame($this->settings()['apiPaymentUrl'], $form->getAction());
        $this->assertSame('POST', $form->getMethod());
        $this->assertSame(['RefID' => 'the-token'], $form->getInputs());
    }

    public function testPaySendsTheMobileNumberOfTheInvoice(): void
    {
        $invoice = (new Invoice)->transactionId('the-token');
        $driver = $this->driver([], $invoice);

        $form = $driver->detail('mobile', '09120000000')->pay();

        $this->assertSame(
            ['RefID' => 'the-token', 'mobileap' => '09120000000'],
            $form->getInputs()
        );
    }

    public function testVerifyVerifiesAndSettlesTheTransaction(): void
    {
        $this->server->queue([
            $this->stubResponse([
                'payGateTranID' => 987654,
                'rrn' => 'rrn-1',
                'refID' => 'reference-1',
                'cardNumber' => '6037****1234',
            ]),
            $this->stubResponse([]),
            $this->stubResponse([]),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('the-token'));

        $receipt = $driver->verify();

        $this->assertSame('asanpardakht', $receipt->getDriver());
        $this->assertSame('987654', $receipt->getReferenceId());
        $this->assertSame('rrn-1', $receipt->getDetail('referenceNo'));
        $this->assertSame('reference-1', $receipt->getDetail('transactionId'));
        $this->assertSame('6037****1234', $receipt->getDetail('cardNo'));

        $requests = $this->server->requests();

        $this->assertStringStartsWith('/TranResult?', $requests[0]['uri']);
        $this->assertSame('/Verify', $requests[1]['uri']);
        $this->assertSame('/Settlement', $requests[2]['uri']);
        $this->assertSame(987654, json_decode($requests[1]['body'], true)['payGateTranId']);
        $this->assertSame(987654, json_decode($requests[2]['body'], true)['payGateTranId']);
    }

    public function testVerifyFailsWhenTheTransactionCanNotBeLookedUp(): void
    {
        $this->server->queue([$this->stubResponse(['message' => 'not found'], 472)]);

        $driver = $this->driver([], (new Invoice)->transactionId('the-token'));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('no records found');
        $this->expectExceptionCode(472);

        $driver->verify();
    }

    public function testVerifyFailsWhenTheGatewayRefusesTheVerification(): void
    {
        $this->server->queue([
            $this->stubResponse(['payGateTranID' => 987654, 'rrn' => '', 'refID' => '', 'cardNumber' => '']),
            $this->stubResponse(['message' => 'already verified'], 400),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('the-token'));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('bad request');
        $this->expectExceptionCode(400);

        $driver->verify();
    }

    /**
     * The purchase returns the RefID of the gateway, but the transaction is looked up with the
     * local invoice id that the gateway sends back to the callback as `invoice`.
     */
    public function testVerifyLooksTheTransactionUpWithTheInvoiceOfTheCallback(): void
    {
        $this->fakeRequest(['invoice' => '3271625171']);

        $this->server->queue([
            $this->stubResponse([
                'payGateTranID' => 987654,
                'rrn' => 'rrn-1',
                'refID' => 'the-token',
                'cardNumber' => '',
            ]),
            $this->stubResponse([]),
            $this->stubResponse([]),
        ]);

        $receipt = $this->driver([], (new Invoice)->transactionId('the-token'))->verify();

        $this->assertSame('987654', $receipt->getReferenceId());
        $this->assertSame(
            '/TranResult?merchantConfigurationId=1234&localInvoiceId=3271625171',
            $this->server->requests()[0]['uri']
        );
    }

    public function testVerifyLooksTheTransactionUpWithTheTransactionIdWithoutACallback(): void
    {
        $this->server->queue([
            $this->stubResponse(['payGateTranID' => 987654, 'rrn' => '', 'refID' => '', 'cardNumber' => '']),
            $this->stubResponse([]),
            $this->stubResponse([]),
        ]);

        $this->driver([], (new Invoice)->transactionId('3271625171'))->verify();

        $this->assertSame(
            '/TranResult?merchantConfigurationId=1234&localInvoiceId=3271625171',
            $this->server->requests()[0]['uri']
        );
    }

    public function testVerifyRefusesTheTransactionOfAnotherPayment(): void
    {
        $this->fakeRequest(['invoice' => '3271625171']);

        $this->server->queue([
            $this->stubResponse([
                'payGateTranID' => 987654,
                'rrn' => '',
                'refID' => 'another-token',
                'cardNumber' => '',
            ]),
        ]);

        try {
            $this->driver([], (new Invoice)->transactionId('the-token'))->verify();
            $this->fail('The payment of another transaction was verified.');
        } catch (InvalidPaymentException $exception) {
            $this->assertCount(1, $this->server->requests());
        }
    }

    public function testVerifyRefusesTheInvoiceOfTheCallbackWithoutATransactionId(): void
    {
        $this->fakeRequest(['invoice' => '3271625171']);

        $this->server->queue([
            $this->stubResponse([
                'payGateTranID' => 987654,
                'rrn' => '',
                'refID' => 'another-token',
                'cardNumber' => '',
            ]),
        ]);

        try {
            $this->driver()->verify();
            $this->fail('A payment was verified without a transaction id.');
        } catch (InvalidPaymentException) {
            $this->assertCount(1, $this->server->requests());
        }
    }

    public function testTheDriverReversesThePaymentItVerified(): void
    {
        $this->server->queue([
            $this->stubResponse(['payGateTranID' => 987654, 'rrn' => '', 'refID' => 'the-token', 'cardNumber' => '']),
            $this->stubResponse([]),
            $this->stubResponse([]),
            $this->rawStubResponse(''),
        ]);

        $driver = $this->driver([], (new Invoice)->transactionId('the-token'));
        $driver->verify();
        $driver->refund();

        $this->assertSame(
            ['merchantConfigurationId' => 1234, 'payGateTranId' => 987654],
            json_decode($this->server->requests()[3]['body'], true)
        );
    }

    public function testAnOperationFailsWhenTheGatewayCannotBeReached(): void
    {
        $driver = $this->driver(
            ['apiRestPaymentUrl' => 'http://127.0.0.1:1/'],
            (new Invoice)->transactionId('the-token')->referenceId('987654')
        );

        $this->expectException(InvalidRefundException::class);
        $this->expectExceptionMessage('ارتباط با درگاه پرداخت برقرار نشد.');

        $driver->refund();
    }

    #[DataProvider('operations')]
    public function testAnOperationSendsThePayGateTransactionIdOfThePayment(string $operation, string $uri): void
    {
        $this->server->queue([$this->rawStubResponse('')]);

        $receipt = $this->driver([], (new Invoice)->transactionId('the-token')->referenceId('987654'))->{$operation}();

        $this->assertSame('asanpardakht', $receipt->getDriver());
        $this->assertSame('987654', $receipt->getReferenceId());

        $request = $this->server->requests()[0];

        $this->assertSame('POST', $request['method']);
        $this->assertSame($uri, $request['uri']);
        $this->assertSame(
            ['merchantConfigurationId' => 1234, 'payGateTranId' => 987654],
            json_decode($request['body'], true)
        );
        $this->assertSame('the-user', $request['headers']['usr']);
        $this->assertSame('the-password', $request['headers']['pwd']);
    }

    #[DataProvider('operationFailures')]
    public function testAnOperationFailsWithTheTranslatedStatusOfTheGateway(string $operation, string $exception): void
    {
        $this->server->queue([$this->stubResponse(['message' => 'too late'], 400)]);

        $driver = $this->driver([], (new Invoice)->transactionId('the-token')->referenceId('987654'));

        $this->expectException($exception);
        $this->expectExceptionMessage('bad request');
        $this->expectExceptionCode(400);

        $driver->{$operation}();
    }

    #[DataProvider('operationFailures')]
    public function testAnOperationNeedsThePayGateTransactionIdOfThePayment(string $operation, string $exception): void
    {
        $driver = $this->driver([], (new Invoice)->transactionId('the-token'));

        try {
            $driver->{$operation}();

            $this->fail('The operation did not need the pay gate transaction id.');
        } catch (InvalidPaymentException $failure) {
            $this->assertInstanceOf($exception, $failure);
            $this->assertSame('The reference id of the payment is missing.', $failure->getMessage());
            $this->assertSame([], $this->server->requests());
        }
    }

    public function testARefundOfAPartOfThePaymentIsRefusedWithoutAskingTheGateway(): void
    {
        $driver = $this->driver([], (new Invoice)->amount(1000)->transactionId('the-token')->referenceId('987654'));

        try {
            $driver->refund(300);

            $this->fail('A part of the payment was refunded.');
        } catch (InvalidRefundException $exception) {
            $this->assertSame('The gateway can only refund the whole amount of the payment.', $exception->getMessage());
            $this->assertSame([], $this->server->requests());
        }
    }

    public static function operations(): array
    {
        return [
            'refund' => ['refund', '/Reverse'],
            'cancel' => ['cancel', '/Cancel'],
        ];
    }

    /**
     * The operations, with the exception each of them fails with.
     */
    public static function operationFailures(): array
    {
        return [
            'refund' => ['refund', InvalidRefundException::class],
            'cancel' => ['cancel', InvalidPaymentException::class],
        ];
    }
}
