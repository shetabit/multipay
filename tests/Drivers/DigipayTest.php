<?php

namespace Shetabit\Multipay\Tests\Drivers;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Drivers\Digipay\Digipay;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Tests\Support\StubServer;
use Shetabit\Multipay\Constants\IranCurrency;

/**
 * The driver authenticates itself while it is being constructed, so its client can
 * not be replaced afterwards. The gateway url is pointed at the stub http server
 * instead.
 */
class DigipayTest extends DriverTestCase
{
    private StubServer $server;

    protected function setUp() : void
    {
        parent::setUp();

        $this->server = $this->stubServer();
    }

    protected function driverName() : string
    {
        return 'digipay';
    }

    protected function driverClass() : string
    {
        return Digipay::class;
    }

    protected function settings(array $overrides = []) : array
    {
        return parent::settings(array_merge(['apiPaymentUrl' => rtrim($this->server->url(), '/')], $overrides));
    }

    public function testItAuthenticatesWhileItIsBeingConstructed(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $this->driver(['client_id' => 'the-client', 'client_secret' => 'the-secret']);

        $requests = $this->server->requests();

        $this->assertCount(1, $requests);
        $this->assertSame('/digipay/api/oauth/token', $requests[0]['uri']);
        $this->assertSame(
            'Basic '.base64_encode('the-client:the-secret'),
            $requests[0]['headers']['authorization']
        );
    }

    public function testItFailsWhenTheCredentialsAreWrong(): void
    {
        $this->server->queue([$this->stubResponse(['error' => 'unauthorized'], 401)]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('خطا نام کاربری یا رمز عبور شما اشتباه می‌باشد.');

        $this->driver();
    }

    public function testItFailsWhenTheAuthenticationBreaks(): void
    {
        $this->server->queue([$this->stubResponse(['error' => 'server error'], 500)]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('خطا در هنگام احراز هویت.');

        $this->driver();
    }

    public function testPurchaseReturnsTheTicketOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay/ticket-1']),
        ]);

        $driver = $this->driver();

        $transactionId = $driver->detail('mobile', '09120000000')->amount(1000)->purchase();

        $this->assertSame('ticket-1', $transactionId);
        $this->assertSame('ticket-1', $driver->getInvoice()->getTransactionId());

        $request = $this->server->requests()[1];
        $body = json_decode($request['body'], true);

        $this->assertSame('/digipay/api/tickets/business?type=11', $request['uri']);
        $this->assertSame('Bearer oauth-token', $request['headers']['authorization']);
        $this->assertSame('WEB', $request['headers']['agent']);
        $this->assertSame(1000, $body['amount']);
        $this->assertSame('09120000000', $body['cellNumber']);
        $this->assertSame($this->settings()['callbackUrl'], $body['callbackUrl']);
    }

    public function testPurchaseSendsTheAmountInRial(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay']),
        ]);

        $this->driver(['currency' => IranCurrency::TOMAN])->detail('mobile', '09120000000')->amount(1000)->purchase();

        $body = json_decode($this->server->requests()[1]['body'], true);

        $this->assertSame(10000, $body['amount']);
    }

    public function testPurchaseSendsTheOptionalDetailsOfTheInvoice(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay']),
        ]);

        $basket = [['name' => 'a product', 'amount' => 1000]];

        $this->driver()
            ->detail([
                'mobile' => '09120000000',
                'digipayType' => 0,
                'agent' => 'MOBILE',
                'basketDetailsDto' => $basket,
                'preferredGateway' => 'SEP',
            ])
            ->amount(1000)
            ->purchase();

        $request = $this->server->requests()[1];
        $body = json_decode($request['body'], true);

        $this->assertSame('/digipay/api/tickets/business?type=0', $request['uri']);
        $this->assertSame('MOBILE', $request['headers']['agent']);
        $this->assertSame($basket, $body['basketDetailsDto']);
        $this->assertSame('SEP', $body['preferredGateway']);
    }

    public function testPurchaseFailsWithTheMessageOfTheGateway(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['result' => ['message' => 'the amount is not valid']], 400),
        ]);

        $driver = $this->driver();

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('the amount is not valid');

        $driver->detail('mobile', '09120000000')->amount(1000)->purchase();
    }

    public function testPayRedirectsToTheUrlOfThePurchase(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay/ticket-1']),
        ]);

        $driver = $this->driver();
        $driver->detail('mobile', '09120000000')->amount(1000)->purchase();

        $form = $driver->pay();

        $this->assertSame('https://mydigipay.com/pay/ticket-1', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame([], $form->getInputs());
    }

    public function testVerifyReturnsAReceipt(): void
    {
        $this->fakeRequest(['type' => 11, 'trackingCode' => 'tracking-1']);

        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['trackingCode' => 'tracking-1', 'paymentMethod' => 'IPG']),
        ]);

        $receipt = $this->driver()->verify();

        $this->assertSame('digipay', $receipt->getDriver());
        $this->assertSame('tracking-1', $receipt->getReferenceId());
        $this->assertSame('IPG', $receipt->getDetail('paymentMethod'));
        $this->assertSame(
            '/digipay/api/purchases/verify/tracking-1?type=11',
            $this->server->requests()[1]['uri']
        );
    }

    public function testVerifyFailsWithTheMessageOfTheGateway(): void
    {
        $this->fakeRequest(['type' => 11, 'trackingCode' => 'tracking-1']);

        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['result' => ['message' => 'the ticket was not paid']], 400),
        ]);

        $driver = $this->driver();

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('the ticket was not paid');

        $driver->verify();
    }

    public function testVerifyFailsWithAGenericMessageWhenTheGatewayIsSilent(): void
    {
        $this->fakeRequest(['type' => 11, 'trackingCode' => 'tracking-1']);

        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse([], 500),
        ]);

        $driver = $this->driver();

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('تراکنش تایید نشد');

        $driver->verify();
    }

    public function testReverseSendsTheTrackingCodeOfThePayment(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['result' => ['code' => 0], 'trackingCode' => 'tracking-1']),
        ]);

        $receipt = $this->driver([], $this->paidInvoice())->reverse();

        $this->assertSame('digipay', $receipt->getDriver());
        $this->assertSame('tracking-1', $receipt->getReferenceId());
        $this->assertSame(['code' => 0], $receipt->getDetail('result'));

        $request = $this->server->requests()[1];

        $this->assertSame('POST', $request['method']);
        $this->assertSame('/digipay/api/reverse?type=11', $request['uri']);
        $this->assertSame(
            ['trackingCode' => 'tracking-1', 'providerId' => 'ticket-1'],
            json_decode($request['body'], true)
        );
        $this->assertSame('Bearer oauth-token', $request['headers']['authorization']);
    }

    public function testReverseSendsTheProviderIdOfTheInvoiceWithoutATransactionId(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['result' => ['code' => 0]]),
        ]);

        $invoice = (new Invoice)->referenceId('tracking-1')->detail(['type' => 11, 'providerId' => 'order-1']);

        $this->driver([], $invoice)->reverse();

        $this->assertSame('order-1', json_decode($this->server->requests()[1]['body'], true)['providerId']);
    }

    public function testReverseNeedsAProviderId(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver([], (new Invoice)->referenceId('tracking-1')->detail('type', 11));

        try {
            $driver->reverse();
            $this->fail('The payment was reversed without a provider id.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('"providerId" is required for this method.', $exception->getMessage());
            $this->assertCount(1, $this->server->requests());
        }
    }

    public function testRefundGivesTheAmountOfTheInvoiceBack(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['result' => ['code' => 0], 'refundTrackingCode' => 'refund-1']),
        ]);

        $invoice = $this->paidInvoice()->detail('providerId', 'refund-1');

        $receipt = $this->driver(['currency' => IranCurrency::TOMAN], $invoice)->refund();

        $this->assertSame('tracking-1', $receipt->getReferenceId());
        $this->assertSame('refund-1', $receipt->getDetail('refundTrackingCode'));

        $request = $this->server->requests()[1];

        $this->assertSame('/digipay/api/refunds?type=11', $request['uri']);
        $this->assertSame(
            ['providerId' => 'refund-1', 'amount' => 20000, 'saleTrackingCode' => 'tracking-1'],
            json_decode($request['body'], true)
        );
    }

    public function testRefundGivesTheGivenAmountBack(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['result' => ['code' => 0]]),
        ]);

        $invoice = $this->paidInvoice()->detail('providerId', 'refund-1');

        $this->driver(['currency' => IranCurrency::TOMAN], $invoice)->refund(500);

        $this->assertSame(5000, json_decode($this->server->requests()[1]['body'], true)['amount']);
    }

    public function testRefundNeedsTheProviderIdOfTheRefund(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver([], $this->paidInvoice());

        try {
            $driver->refund();
            $this->fail('The payment was refunded without a provider id.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('"providerId" is required for this method.', $exception->getMessage());
            $this->assertCount(1, $this->server->requests());
        }
    }

    public function testAnOperationFailsWhenTheGatewayCannotBeReached(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver([], $this->paidInvoice()->detail('providerId', 'refund-1'));
        $this->fakeHttp($driver, [new ConnectException('timed out', new Request('POST', 'refunds'))]);

        try {
            $driver->refund();
            $this->fail('The refund did not fail.');
        } catch (InvalidPaymentException $exception) {
            $this->assertInstanceOf(ConnectException::class, $exception->getPrevious());
        }
    }

    public function testRefundNeedsAPositiveAmount(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver([], $this->paidInvoice());

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('The amount to refund must be greater than zero.');

        $driver->refund(0);
    }

    public function testDeliverSendsTheDeliveryOfTheGoods(): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['result' => ['code' => 0]]),
        ]);

        $invoice = $this->paidInvoice()->detail([
            'type' => 5,
            'invoiceNumber' => 'invoice-1',
            'deliveryDate' => '2026-12-18',
            'products' => ['the product'],
        ]);

        $receipt = $this->driver([], $invoice)->deliver();

        $this->assertSame('tracking-1', $receipt->getReferenceId());

        $request = $this->server->requests()[1];

        $this->assertSame('/digipay/api/purchases/deliver?type=5', $request['uri']);
        $this->assertSame(
            [
                'invoiceNumber' => 'invoice-1',
                'deliveryDate' => '2026-12-18',
                'trackingCode' => 'tracking-1',
                'products' => ['the product'],
            ],
            json_decode($request['body'], true)
        );
    }

    public function testDeliverIsOnlyForTheTicketsThatNeedADelivery(): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver([], $this->paidInvoice());

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('This method is not supported for this type.');

        $driver->deliver();
    }

    #[DataProvider('operations')]
    public function testAnOperationNeedsTheTicketType(string $operation): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $invoice = (new Invoice)->amount(2000)->transactionId('ticket-1')->referenceId('tracking-1');

        $driver = $this->driver([], $invoice->detail('providerId', 'refund-1'));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('"type" is required for this method.');

        $driver->{$operation}();
    }

    #[DataProvider('operations')]
    public function testAnOperationNeedsTheTrackingCodeOfThePayment(string $operation): void
    {
        $this->server->queue([$this->stubResponse(['access_token' => 'oauth-token'])]);

        $driver = $this->driver([], (new Invoice)->amount(2000)->transactionId('ticket-1')->detail([
            'type' => 5,
            'invoiceNumber' => 'invoice-1',
            'deliveryDate' => '2026-12-18',
            'products' => ['the product'],
        ]));

        try {
            $driver->{$operation}();

            $this->fail('The operation did not need the tracking code.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('The reference id of the payment is missing.', $exception->getMessage());
            $this->assertCount(1, $this->server->requests());
        }
    }

    #[DataProvider('operations')]
    public function testAnOperationFailsWithTheMessageOfTheGateway(string $operation): void
    {
        $this->server->queue([
            $this->stubResponse(['access_token' => 'oauth-token']),
            $this->stubResponse(['result' => ['code' => 9011, 'message' => 'not allowed']]),
        ]);

        $driver = $this->driver([], $this->paidInvoice()->detail([
            'type' => 5,
            'providerId' => 'refund-1',
            'invoiceNumber' => 'invoice-1',
            'deliveryDate' => '2026-12-18',
            'products' => ['the product'],
        ]));

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('not allowed');

        $driver->{$operation}();
    }

    public static function operations(): array
    {
        return [
            'reverse' => ['reverse'],
            'refund' => ['refund'],
            'deliver' => ['deliver'],
        ];
    }

    /**
     * An invoice that was purchased and verified with a ticket of type 11.
     */
    private function paidInvoice(): Invoice
    {
        return (new Invoice)
            ->amount(2000)
            ->transactionId('ticket-1')
            ->referenceId('tracking-1')
            ->detail('type', 11);
    }
}
