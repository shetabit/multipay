<?php

namespace Shetabit\Multipay\Tests\Drivers;

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Shetabit\Multipay\Drivers\Digipay\Digipay;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Constants\IranCurrency;

/**
 * The driver authenticates itself on its first request, so the answer to the
 * authentication comes first in the queue of the responses.
 */
class DigipayTest extends DriverTestCase
{
    protected function driverName() : string
    {
        return 'digipay';
    }

    protected function driverClass() : string
    {
        return Digipay::class;
    }

    public function testItDoesNotTalkToTheGatewayWhileItIsBeingConstructed(): void
    {
        $server = $this->stubServer();

        $this->driver(['apiPaymentUrl' => rtrim($server->url(), '/')]);

        $this->assertSame([], $server->requests());
    }

    public function testItAuthenticatesOnTheFirstRequest(): void
    {
        $driver = $this->driver(['client_id' => 'the-client', 'client_secret' => 'the-secret']);
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay/ticket-1']),
        ]);

        $driver->detail('mobile', '09120000000')->amount(1000)->purchase();

        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/digipay/api/oauth/token');
        $this->assertSame(
            'Basic '.base64_encode('the-client:the-secret'),
            $this->request()->getHeaderLine('Authorization')
        );
        $this->assertSame('Bearer oauth-token', $this->request(1)->getHeaderLine('Authorization'));
    }

    public function testItAuthenticatesOnlyOnce(): void
    {
        $this->fakeRequest(['type' => 11, 'trackingCode' => 'tracking-1']);

        $driver = $this->driver([], $this->paidInvoice());
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['trackingCode' => 'tracking-1', 'amount' => 2000]),
            $this->jsonResponse(['result' => ['status' => 0]]),
        ]);

        $driver->verify();
        $driver->refund();

        $this->assertSame(3, $this->requestCount());
        $this->assertSame('Bearer oauth-token', $this->request(1)->getHeaderLine('Authorization'));
        $this->assertSame('Bearer oauth-token', $this->request(2)->getHeaderLine('Authorization'));
    }

    #[DataProvider('stages')]
    public function testItFailsWhenTheCredentialsAreWrong(
        string $stage,
        string $exception,
        array $arguments = []
    ): void {
        $driver = $this->driver([], $this->invoiceForAnyStage());
        $this->fakeHttp($driver, [$this->jsonResponse(['error' => 'unauthorized'], 401)]);

        try {
            $driver->{$stage}(...$arguments);

            $this->fail("The $stage did not fail.");
        } catch (PurchaseFailedException|InvalidPaymentException $failure) {
            $this->assertInstanceOf($exception, $failure);
            $this->assertSame('خطا نام کاربری یا رمز عبور شما اشتباه می‌باشد.', $failure->getMessage());
            $this->assertSame(1, $this->requestCount());
        }
    }

    public function testItFailsWhenTheAuthenticationBreaks(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->jsonResponse(['error' => 'server error'], 500)]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('خطا در هنگام احراز هویت.');

        $driver->detail('mobile', '09120000000')->amount(1000)->purchase();
    }

    #[DataProvider('stages')]
    public function testItFailsWhenTheGatewayCannotBeReachedToAuthenticate(
        string $stage,
        string $exception,
        array $arguments = []
    ): void {
        $driver = $this->driver([], $this->invoiceForAnyStage());
        $this->fakeHttp($driver, [new ConnectException('timed out', new Request('POST', 'oauth'))]);

        try {
            $driver->{$stage}(...$arguments);

            $this->fail("The $stage did not fail.");
        } catch (PurchaseFailedException|InvalidPaymentException $failure) {
            $this->assertInstanceOf($exception, $failure);
            $this->assertSame('خطا در هنگام احراز هویت.', $failure->getMessage());
            $this->assertInstanceOf(ConnectException::class, $failure->getPrevious());
            $this->assertSame(1, $this->requestCount());
        }
    }

    /**
     * The stages that talk to the gateway, with the exception each of them fails with and the arguments of the stage.
     */
    public static function stages(): array
    {
        return [
            'purchase' => ['purchase', PurchaseFailedException::class],
            'verify' => ['verify', InvalidPaymentException::class],
            'settle' => ['settle', InvalidPaymentException::class],
            'refund' => ['refund', InvalidRefundException::class],
            'refund of an amount' => ['refund', InvalidRefundException::class, [500]],
        ];
    }

    public function testPurchaseReturnsTheTicketOfTheGateway(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay/ticket-1']),
        ]);

        $transactionId = $driver->detail('mobile', '09120000000')->amount(1000)->purchase();

        $this->assertSame('ticket-1', $transactionId);
        $this->assertSame('ticket-1', $driver->getInvoice()->getTransactionId());

        $body = $this->requestJson(1);

        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/digipay/api/tickets/business?type=11', 1);
        $this->assertSame('Bearer oauth-token', $this->request(1)->getHeaderLine('Authorization'));
        $this->assertSame('WEB', $this->request(1)->getHeaderLine('Agent'));
        $this->assertSame(1000, $body['amount']);
        $this->assertSame('09120000000', $body['cellNumber']);
        $this->assertSame($this->settings()['callbackUrl'], $body['callbackUrl']);
    }

    public function testPurchaseSendsTheAmountInRial(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay']),
        ]);

        $driver->detail('mobile', '09120000000')->amount(1000)->purchase();

        $this->assertSame(10000, $this->requestJson(1)['amount']);
    }

    public function testPurchaseSendsTheOptionalDetailsOfTheInvoice(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay']),
        ]);

        $basket = [['name' => 'a product', 'amount' => 1000]];

        $driver
            ->detail([
                'mobile' => '09120000000',
                'digipayType' => 0,
                'agent' => 'MOBILE',
                'basketDetailsDto' => $basket,
                'preferredGateway' => 'SEP',
            ])
            ->amount(1000)
            ->purchase();

        $body = $this->requestJson(1);

        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/digipay/api/tickets/business?type=0', 1);
        $this->assertSame('MOBILE', $this->request(1)->getHeaderLine('Agent'));
        $this->assertSame($basket, $body['basketDetailsDto']);
        $this->assertSame('SEP', $body['preferredGateway']);
    }

    public function testPurchaseSendsTheUuidOfTheInvoiceAsTheProviderId(): void
    {
        $driver = $this->driver([], (new Invoice)->uuid('order-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay']),
        ]);

        $driver->detail('mobile', '09120000000')->amount(1000)->purchase();

        $this->assertSame('order-1', $this->requestJson(1)['providerId']);
        $this->assertSame('order-1', $driver->getInvoice()->getUuid());
    }

    public function testPurchaseSendsTheProviderIdDetailOfTheInvoice(): void
    {
        $driver = $this->driver([], (new Invoice)->uuid('order-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay']),
        ]);

        $driver->detail(['mobile' => '09120000000', 'providerId' => 'provider-1'])->amount(1000)->purchase();

        $this->assertSame('provider-1', $this->requestJson(1)['providerId']);
        $this->assertSame('order-1', $driver->getInvoice()->getUuid());
    }

    #[DataProvider('mobileNumberDetails')]
    public function testPurchaseSendsTheMobileNumberOfThePayer(string $detail): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay']),
        ]);

        $driver->detail($detail, '09120000000')->amount(1000)->purchase();

        $this->assertSame('09120000000', $this->requestJson(1)['cellNumber']);
    }

    /**
     * The details the mobile number of the payer can be given in.
     */
    public static function mobileNumberDetails(): array
    {
        return [
            'phone' => ['phone'],
            'cellphone' => ['cellphone'],
            'mobile' => ['mobile'],
        ];
    }

    public function testPurchaseNeedsTheMobileNumberOfThePayer(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        try {
            $driver->amount(1000)->purchase();

            $this->fail('The purchase did not need the mobile number.');
        } catch (PurchaseFailedException $exception) {
            $this->assertSame('شماره موبایل الزامی است.', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    public function testPurchaseFailsWithTheMessageOfTheGateway(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['result' => ['message' => 'the amount is not valid']], 400),
        ]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage('the amount is not valid');

        $driver->detail('mobile', '09120000000')->amount(1000)->purchase();
    }

    public function testPayRedirectsToTheUrlOfThePurchase(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['ticket' => 'ticket-1', 'redirectUrl' => 'https://mydigipay.com/pay/ticket-1']),
        ]);

        $driver->detail('mobile', '09120000000')->amount(1000)->purchase();

        $form = $driver->pay();

        $this->assertSame('https://mydigipay.com/pay/ticket-1', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
        $this->assertSame([], $form->getInputs());
    }

    public function testVerifyReturnsAReceipt(): void
    {
        $this->fakeRequest([
            'type' => 11,
            'trackingCode' => 'tracking-1',
            'providerId' => 'order-1',
            'amount' => '1000',
        ]);

        $driver = $this->driver([], new Invoice()->amount(1000));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['trackingCode' => 'tracking-1', 'amount' => 1000, 'paymentGateway' => 3]),
        ]);

        $receipt = $driver->verify();

        $this->assertSame('digipay', $receipt->getDriver());
        $this->assertSame('tracking-1', $receipt->getReferenceId());
        $this->assertSame(3, $receipt->getDetail('paymentGateway'));
        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/digipay/api/purchases/verify?type=11', 1);
    }

    public function testVerifyComparesTheAmountsInRial(): void
    {
        $this->fakeRequest([
            'type' => 11,
            'trackingCode' => 'tracking-1',
            'providerId' => 'order-1',
            'amount' => '10000',
        ]);

        $driver = $this->driver(['currency' => IranCurrency::TOMAN], new Invoice()->amount(1000));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['trackingCode' => 'tracking-1', 'amount' => 10000]),
        ]);

        $this->assertSame('tracking-1', $driver->verify()->getReferenceId());
    }

    public function testVerifyWorksWithoutTheAmountInTheCallback(): void
    {
        $this->fakeRequest(['type' => 11, 'trackingCode' => 'tracking-1', 'providerId' => 'order-1']);

        $driver = $this->driver([], new Invoice()->amount(1000));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['trackingCode' => 'tracking-1', 'amount' => 1000]),
        ]);

        $this->assertSame('tracking-1', $driver->verify()->getReferenceId());
    }

    public function testVerifyRefusesACallbackOfAnotherAmountWithoutVerifyingIt(): void
    {
        $this->fakeRequest([
            'type' => 11,
            'trackingCode' => 'tracking-1',
            'providerId' => 'order-1',
            'amount' => '999',
        ]);

        $driver = $this->driver([], new Invoice()->amount(1000));
        $this->fakeHttp($driver, []);

        try {
            $driver->verify();
            $this->fail('The payment of another amount was verified.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('مبلغ تراکنش با مبلغ فاکتور مطابقت ندارد', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    #[DataProvider('answersOfAnotherAmount')]
    public function testVerifyRefusesAnAnswerOfAnotherAmount(array $answer): void
    {
        $this->fakeRequest(['type' => 11, 'trackingCode' => 'tracking-1', 'providerId' => 'order-1']);

        $driver = $this->driver([], new Invoice()->amount(1000));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['result' => ['status' => 0], 'trackingCode' => 'tracking-1'] + $answer),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('مبلغ تراکنش تاییدشده با مبلغ فاکتور مطابقت ندارد');

        $driver->verify();
    }

    /**
     * Answers of a successful verification that do not confirm the amount of the invoice.
     */
    public static function answersOfAnotherAmount(): array
    {
        return [
            'another amount' => [['amount' => 999]],
            'no amount' => [[]],
            'an amount that is no number' => [['amount' => 'one thousand']],
        ];
    }

    public function testVerifySendsTheTrackingCodeAndTheProviderIdOfTheCallback(): void
    {
        $this->fakeRequest(['type' => 13, 'trackingCode' => 'tracking-1', 'providerId' => 'order-1']);

        $driver = $this->driver([], new Invoice()->amount(1000));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'result' => ['status' => 0, 'message' => 'عملیات با موفقیت انجام شد'],
                'trackingCode' => 'tracking-1',
                'providerId' => 'order-1',
                'amount' => 1000,
            ]),
        ]);

        $driver->verify();

        $this->assertSame('POST', $this->request(1)->getMethod());
        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/digipay/api/purchases/verify?type=13', 1);
        $this->assertSame(['trackingCode' => 'tracking-1', 'providerId' => 'order-1'], $this->requestJson(1));
        $this->assertSame('application/json; charset=UTF-8', $this->request(1)->getHeaderLine('Content-Type'));
        $this->assertSame('Bearer oauth-token', $this->request(1)->getHeaderLine('Authorization'));
    }

    public function testVerifySendsTheProviderIdDetailOfTheInvoice(): void
    {
        $this->fakeRequest(['type' => 11, 'trackingCode' => 'tracking-1', 'providerId' => 'order-2']);

        $driver = $this->driver([], new Invoice()->amount(1000)->detail('providerId', 'order-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['trackingCode' => 'tracking-1', 'providerId' => 'order-1', 'amount' => 1000]),
        ]);

        $driver->verify();

        $this->assertSame(['trackingCode' => 'tracking-1', 'providerId' => 'order-1'], $this->requestJson(1));
    }

    public function testVerifyFailsWithTheMessageOfTheGateway(): void
    {
        $this->fakeRequest(['type' => 11, 'trackingCode' => 'tracking-1']);

        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['result' => ['message' => 'the ticket was not paid']], 400),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('the ticket was not paid');

        $driver->verify();
    }

    public function testVerifyFailsWhenTheGatewayDoesNotConfirmThePayment(): void
    {
        $this->fakeRequest(['type' => 13, 'trackingCode' => 'tracking-1', 'providerId' => 'order-1']);

        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([
                'result' => ['status' => 9011, 'message' => 'نتیجه تایید خرید نامشخص است'],
                'trackingCode' => 'tracking-1',
            ]),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('نتیجه تایید خرید نامشخص است');

        $driver->verify();
    }

    public function testVerifyFailsWithAGenericMessageWhenTheGatewayIsSilent(): void
    {
        $this->fakeRequest(['type' => 11, 'trackingCode' => 'tracking-1']);

        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse([], 500),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('تراکنش تایید نشد');

        $driver->verify();
    }

    public function testARefundOfTheWholePaymentReversesThePurchase(): void
    {
        $driver = $this->driver([], $this->paidInvoice());
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['result' => ['status' => 0], 'trackingCode' => 'tracking-1']),
        ]);

        $receipt = $driver->refund();

        $this->assertSame('digipay', $receipt->getDriver());
        $this->assertSame('tracking-1', $receipt->getReferenceId());
        $this->assertSame(['status' => 0], $receipt->getDetail('result'));

        $this->assertSame('POST', $this->request(1)->getMethod());
        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/digipay/api/reverse?type=11', 1);
        $this->assertSame(['trackingCode' => 'tracking-1', 'providerId' => 'ticket-1'], $this->requestJson(1));
        $this->assertSame('Bearer oauth-token', $this->request(1)->getHeaderLine('Authorization'));
    }

    public function testTheReverseSendsTheProviderIdDetailOfTheInvoice(): void
    {
        $driver = $this->driver([], $this->paidInvoice()->detail('providerId', 'order-1'));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['result' => ['status' => 0]]),
        ]);

        $driver->refund();

        $this->assertSame('order-1', $this->requestJson(1)['providerId']);
    }

    public function testTheReverseNeedsAProviderId(): void
    {
        $driver = $this->driver([], (new Invoice)->referenceId('tracking-1')->detail('type', 11));
        $this->fakeHttp($driver, []);

        try {
            $driver->refund();
            $this->fail('The payment was reversed without a provider id.');
        } catch (InvalidRefundException $exception) {
            $this->assertSame('"providerId" is required for this method.', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    public function testARefundOfAnAmountSendsARefundRequest(): void
    {
        $invoice = $this->paidInvoice()->detail('providerId', 'refund-1');

        $driver = $this->driver(['currency' => IranCurrency::TOMAN], $invoice);
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['result' => ['status' => 0], 'refundTrackingCode' => 'refund-1']),
        ]);

        $receipt = $driver->refund(2000);

        $this->assertSame('tracking-1', $receipt->getReferenceId());
        $this->assertSame('refund-1', $receipt->getDetail('refundTrackingCode'));

        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/digipay/api/refunds?type=11', 1);
        $this->assertSame(
            ['providerId' => 'refund-1', 'amount' => 20000, 'saleTrackingCode' => 'tracking-1'],
            $this->requestJson(1)
        );
    }

    public function testRefundGivesTheGivenAmountBack(): void
    {
        $invoice = $this->paidInvoice()->detail('providerId', 'refund-1');

        $driver = $this->driver(['currency' => IranCurrency::TOMAN], $invoice);
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['result' => ['status' => 0]]),
        ]);

        $driver->refund(500);

        $this->assertSame(5000, $this->requestJson(1)['amount']);
    }

    public function testRefundNeedsTheProviderIdOfTheRefund(): void
    {
        $driver = $this->driver([], $this->paidInvoice());
        $this->fakeHttp($driver, []);

        try {
            $driver->refund(500);
            $this->fail('The payment was refunded without a provider id.');
        } catch (InvalidRefundException $exception) {
            $this->assertSame('"providerId" is required for this method.', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    #[DataProvider('stages')]
    public function testAStageFailsWhenTheGatewayCannotBeReached(
        string $stage,
        string $exception,
        array $arguments = []
    ): void {
        $driver = $this->driver([], $this->invoiceForAnyStage());
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            new ConnectException('timed out', new Request('POST', 'digipay')),
        ]);

        try {
            $driver->{$stage}(...$arguments);

            $this->fail("The $stage did not fail.");
        } catch (PurchaseFailedException|InvalidPaymentException $failure) {
            $this->assertInstanceOf($exception, $failure);
            $this->assertInstanceOf(ConnectException::class, $failure->getPrevious());
            $this->assertSame(2, $this->requestCount());
        }
    }

    public function testRefundNeedsAPositiveAmount(): void
    {
        $driver = $this->driver([], $this->paidInvoice());
        $this->fakeHttp($driver, []);

        $this->expectException(InvalidRefundException::class);
        $this->expectExceptionMessage('The amount to refund must be greater than zero.');

        $driver->refund(0);
    }

    public function testSettleSendsTheDeliveryOfTheGoods(): void
    {
        $invoice = $this->paidInvoice()->detail([
            'type' => 5,
            'invoiceNumber' => 'invoice-1',
            'deliveryDate' => new DateTimeImmutable('2026-12-18 10:30:00.250', new DateTimeZone('Asia/Tehran')),
            'products' => ['the product'],
        ]);

        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['result' => ['status' => 0]]),
        ]);

        $receipt = $driver->settle();

        $this->assertSame('tracking-1', $receipt->getReferenceId());

        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/digipay/api/purchases/deliver?type=5', 1);
        $this->assertSame(
            [
                'invoiceNumber' => 'invoice-1',
                'deliveryDate' => 1797577200250,
                'trackingCode' => 'tracking-1',
                'products' => ['the product'],
            ],
            $this->requestJson(1)
        );
    }

    public function testSettleSendsADateWithTheTimeOfTheRequest(): void
    {
        $driver = $this->driver([], $this->paidInvoice()->detail([
            'type' => 13,
            'invoiceNumber' => 'invoice-1',
            'deliveryDate' => '2026-12-18',
            'products' => ['the product'],
        ]));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['result' => ['status' => 0]]),
        ]);

        $before = DateTime::createFromFormat('Y-m-d', '2026-12-18')->getTimestamp() * 1000;
        $driver->settle();
        $after = DateTime::createFromFormat('Y-m-d', '2026-12-18')->getTimestamp() * 1000;

        $deliveryDate = $this->requestJson(1)['deliveryDate'];

        $this->assertIsInt($deliveryDate);
        $this->assertGreaterThanOrEqual($before, $deliveryDate);
        $this->assertLessThanOrEqual($after, $deliveryDate);
    }

    public function testSettleNeedsADeliveryDateItCanRead(): void
    {
        $driver = $this->driver([], $this->paidInvoice()->detail([
            'type' => 5,
            'invoiceNumber' => 'invoice-1',
            'deliveryDate' => '18.12.2026',
            'products' => ['the product'],
        ]));
        $this->fakeHttp($driver, []);

        try {
            $driver->settle();
            $this->fail('The delivery was sent with a date the driver can not read.');
        } catch (InvalidPaymentException $exception) {
            $this->assertSame('"deliveryDate" must be a DateTimeInterface or a Y-m-d date.', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    public function testSettleIsOnlyForTheTicketsThatNeedADelivery(): void
    {
        $driver = $this->driver([], $this->paidInvoice());
        $this->fakeHttp($driver, []);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('This method is not supported for this type.');

        $driver->settle();
    }

    #[DataProvider('operations')]
    public function testAnOperationNeedsTheTicketType(
        string $operation,
        string $exception,
        array $arguments = []
    ): void {
        $invoice = (new Invoice)->amount(2000)->transactionId('ticket-1')->referenceId('tracking-1');

        $driver = $this->driver([], $invoice->detail('providerId', 'refund-1'));
        $this->fakeHttp($driver, []);

        $this->expectException($exception);
        $this->expectExceptionMessage('"type" is required for this method.');

        $driver->{$operation}(...$arguments);
    }

    #[DataProvider('operations')]
    public function testAnOperationNeedsTheTrackingCodeOfThePayment(
        string $operation,
        string $exception,
        array $arguments = []
    ): void {
        $driver = $this->driver([], (new Invoice)->amount(2000)->transactionId('ticket-1')->detail([
            'type' => 5,
            'invoiceNumber' => 'invoice-1',
            'deliveryDate' => '2026-12-18',
            'products' => ['the product'],
        ]));
        $this->fakeHttp($driver, []);

        try {
            $driver->{$operation}(...$arguments);

            $this->fail('The operation did not need the tracking code.');
        } catch (InvalidPaymentException $failure) {
            $this->assertInstanceOf($exception, $failure);
            $this->assertSame('The reference id of the payment is missing.', $failure->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    #[DataProvider('refusedOperations')]
    public function testAnOperationFailsWithTheMessageOfTheGateway(
        string $operation,
        string $exception,
        int $httpStatus,
        array $arguments = []
    ): void {
        $driver = $this->driver([], $this->paidInvoice()->detail([
            'type' => 5,
            'providerId' => 'refund-1',
            'invoiceNumber' => 'invoice-1',
            'deliveryDate' => '2026-12-18',
            'products' => ['the product'],
        ]));
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(
                ['result' => ['status' => 9035, 'message' => 'not allowed', 'level' => 'WARN']],
                $httpStatus
            ),
        ]);

        $this->expectException($exception);
        $this->expectExceptionMessage('not allowed');

        $driver->{$operation}(...$arguments);
    }

    /**
     * The operations on a verified payment, with the exception each of them fails with and its arguments.
     */
    public static function operations(): array
    {
        return [
            'settle' => ['settle', InvalidPaymentException::class],
            'refund' => ['refund', InvalidRefundException::class],
            'refund of an amount' => ['refund', InvalidRefundException::class, [500]],
        ];
    }

    /**
     * The operations, each with an answer that refuses it: the status of the result is not 0.
     */
    public static function refusedOperations(): array
    {
        $refused = [];

        foreach (self::operations() as $name => $operation) {
            $refused["$name, http 200"] = [$operation[0], $operation[1], 200, $operation[2] ?? []];
            $refused["$name, http 422"] = [$operation[0], $operation[1], 422, $operation[2] ?? []];
        }

        return $refused;
    }

    public function testTheRefundConfigurationReturnsTheCertificateFile(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['result' => ['status' => 0], 'certFile' => 'the-certificate']),
        ]);

        $this->assertSame('the-certificate', new ReflectionMethod($driver, 'getRefundConfig')->invoke($driver));
        $this->assertRequestedUrl($this->settings()['apiPaymentUrl'].'/digipay/api/refunds/config', 1);
    }

    public function testTheRefundConfigurationFailsWithTheMessageOfTheGateway(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->authenticationResponse(),
            $this->jsonResponse(['result' => ['status' => 1054, 'message' => 'the input is wrong']]),
        ]);

        $this->expectException(InvalidRefundException::class);
        $this->expectExceptionMessage('the input is wrong');

        new ReflectionMethod($driver, 'getRefundConfig')->invoke($driver);
    }

    /**
     * The answer of the gateway to a successful authentication.
     */
    private function authenticationResponse(): Response
    {
        return $this->jsonResponse(['access_token' => 'oauth-token']);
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

    /**
     * An invoice with everything that any stage of the driver needs.
     */
    private function invoiceForAnyStage(): Invoice
    {
        return $this->paidInvoice()->detail([
            'mobile' => '09120000000',
            'type' => 5,
            'providerId' => 'refund-1',
            'invoiceNumber' => 'invoice-1',
            'deliveryDate' => '2026-12-18',
            'products' => ['the product'],
        ]);
    }
}
