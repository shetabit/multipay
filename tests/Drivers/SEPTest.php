<?php

namespace Shetabit\Multipay\Tests\Drivers;

use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Drivers\SEP\SEP;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Constants\IranCurrency;

class SEPTest extends DriverTestCase
{
    protected function driverName() : string
    {
        return 'sep';
    }

    protected function driverClass() : string
    {
        return SEP::class;
    }

    public function testPurchaseReturnsTheTokenOfTheGateway(): void
    {
        $driver = $this->driver(['terminalId' => 'terminal-1']);
        $this->fakeHttp($driver, [$this->jsonResponse(['status' => 1, 'token' => 'token-1'])]);

        $this->assertSame('token-1', $driver->amount(1000)->purchase());
        $this->assertSame('token-1', $driver->getInvoice()->getTransactionId());
        $this->assertRequestedUrl($this->settings()['normalBaseUrl'].SEP::TOKEN_URL);

        $body = $this->requestJson();

        $this->assertSame('token', $body['action']);
        $this->assertSame('terminal-1', $body['TerminalId']);
        $this->assertSame($this->settings()['callbackUrl'], $body['RedirectUrl']);
        $this->assertSame($driver->getInvoice()->getUuid(), $body['ResNum']);
    }

    public function testPurchaseSendsTheAmountInRial(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [$this->jsonResponse(['status' => 1, 'token' => 'token-1'])]);

        $driver->amount(1000)->purchase();

        $this->assertSame(10000, $this->requestJson()['Amount']);
    }

    public function testPurchaseSendsTheDetailsOfTheInvoice(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->jsonResponse(['status' => 1, 'token' => 'token-1'])]);

        $driver->detail([
            'mobile' => '09120000000',
            'ResNum1' => 'first',
            'ResNum2' => 'second',
            'ResNum3' => 'third',
            'ResNum4' => 'fourth',
        ])->amount(1000)->purchase();

        $body = $this->requestJson();

        $this->assertSame('09120000000', $body['CellNumber']);
        $this->assertSame('first', $body['ResNum1']);
        $this->assertSame('fourth', $body['ResNum4']);
    }

    public function testPurchaseFailsWithTheTranslatedErrorOfTheGateway(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->jsonResponse(['status' => -1, 'errorCode' => -1])]);

        $this->expectException(PurchaseFailedException::class);

        $driver->amount(1000)->purchase();
    }

    #[DataProvider('tokenErrors')]
    public function testPurchaseFailsWithTheMessageOfTheErrorCode(int|string $errorCode, string $message): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->jsonResponse(['status' => -1, 'errorCode' => $errorCode, 'errorDesc' => 'description']),
        ]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionMessage($message);
        $this->expectExceptionCode((int) $errorCode);

        $driver->amount(1000)->purchase();
    }

    public static function tokenErrors(): array
    {
        return [
            'code as a string' => ['5', 'پارامترهای ارسالی نامعتبر است.'],
            'multi-settle policy' => [21, 'محدودیت های مدل چند حسابی رعایت نشده است.'],
        ];
    }

    public function testPayPostsTheTokenToTheGateway(): void
    {
        $invoice = (new Invoice)->transactionId('token-1');
        $form = $this->driver([], $invoice)->pay();

        $this->assertSame($this->settings()['normalBaseUrl'].SEP::PAYMENT_URL, $form->getAction());
        $this->assertSame('POST', $form->getMethod());
        $this->assertSame(['Token' => 'token-1', 'GetMethod' => false], $form->getInputs());
    }

    public function testPayPostsTheTokenToThePaymentPageOfTheTokenResponse(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->jsonResponse(['status' => 1, 'token' => 'token-1'])
                ->withHeader('X-IPG-Url', 'https://neo-pg.sep.ir/transaction/init'),
        ]);

        $driver->amount(1000)->purchase();
        $form = $driver->pay();

        $this->assertSame('https://neo-pg.sep.ir/transaction/init', $form->getAction());
        $this->assertSame('POST', $form->getMethod());
        $this->assertSame(['Token' => 'token-1', 'GetMethod' => false], $form->getInputs());
    }

    #[DataProvider('unusablePaymentPages')]
    public function testPayPostsTheTokenToTheConfiguredPaymentUrlWithoutAUsablePaymentPage(string|null $page): void
    {
        $response = $this->jsonResponse(['status' => 1, 'token' => 'token-1']);
        if ($page !== null) {
            $response = $response->withHeader('X-IPG-Url', $page);
        }

        $driver = $this->driver();
        $this->fakeHttp($driver, [$response]);

        $driver->amount(1000)->purchase();

        $this->assertSame($this->settings()['normalBaseUrl'].SEP::PAYMENT_URL, $driver->pay()->getAction());
    }

    public static function unusablePaymentPages(): array
    {
        return [
            'no header' => [null],
            'empty header' => [''],
            'plain http' => ['http://neo-pg.sep.ir/transaction/init'],
            'no scheme' => ['neo-pg.sep.ir/transaction/init'],
            'not a web url' => ['javascript:alert(1)'],
        ];
    }

    public function testVerifyReturnsAReceipt(): void
    {
        $this->fakeRequest([
            'Status' => 2,
            'RefNum' => 'reference-1',
            'Token' => 'token-1',
            'ResNum' => 'reservation-1',
        ]);

        $invoice = (new Invoice)->transactionId('token-1');
        $driver = $this->driver(['terminalId' => 'terminal-1', 'currency' => IranCurrency::TOMAN], $invoice);
        $this->fakeHttp($driver, [
            $this->jsonResponse([
                'ResultCode' => 0,
                'TransactionDetail' => [
                    'AffectiveAmount' => 10000,
                    'OrginalAmount' => 10000,
                    'StraceNo' => 'trace-1',
                    'StraceDate' => '2024-01-01',
                    'RRN' => 'rrn-1',
                    'RefNum' => 'reference-1',
                    'MaskedPan' => '6037****1234',
                    'TerminalNumber' => 'terminal-1',
                ],
            ]),
        ]);

        $receipt = $driver->amount(1000)->verify();

        $this->assertSame('saman', $receipt->getDriver());
        $this->assertSame('reference-1', $receipt->getReferenceId());
        $this->assertSame('trace-1', $receipt->getDetail('traceNo'));
        $this->assertSame('rrn-1', $receipt->getDetail('referenceNo'));
        $this->assertSame('reservation-1', $receipt->getDetail('transactionId'));
        $this->assertSame('6037****1234', $receipt->getDetail('cardNo'));
        $this->assertSame(10000, $receipt->getDetail('Amount'));
        $this->assertRequestedUrl($this->settings()['normalBaseUrl'].SEP::VERIFICATION_URL);

        $body = $this->requestJson();

        $this->assertSame('reference-1', $body['RefNum']);
        $this->assertSame('terminal-1', $body['TerminalNumber']);
    }

    #[DataProvider('unsuccessfulCallbacks')]
    public function testVerifyFailsWhenTheCallbackReportsAnUnsuccessfulPayment(int $status, string $message): void
    {
        $this->fakeRequest(['Status' => $status]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage($message);
        $this->expectExceptionCode($status);

        $this->driver()->verify();
    }

    public static function unsuccessfulCallbacks(): array
    {
        return [
            'canceled by the payer' => [1, 'تراکنش توسط خریدار لغو شده است.'],
            'no answer in time' => [4, 'کاربر در بازه زمانی تعیین شده پاسخی ارسال نکرده است.'],
            'unknown status' => [0, 'خطای ناشناخته ای رخ داده است.'],
        ];
    }

    public function testVerifyFailsWhenTheTokenOfTheCallbackDoesNotMatchTheInvoice(): void
    {
        $this->fakeRequest(['Status' => 2, 'Token' => 'another-token']);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('اطلاعات پرداخت با فاکتور همخوانی ندارد.');

        $this->driver([], (new Invoice)->transactionId('token-1'))->verify();
    }

    public function testVerifyFailsWhenTheVerifiedAmountDoesNotMatchTheInvoice(): void
    {
        $this->fakeRequest(['Status' => 2, 'Token' => 'token-1', 'RefNum' => 'reference-1']);

        $driver = $this->driver(['currency' => IranCurrency::TOMAN], (new Invoice)->transactionId('token-1'));
        $this->fakeHttp($driver, [
            $this->jsonResponse([
                'ResultCode' => 0,
                'TransactionDetail' => ['AffectiveAmount' => 5000],
            ]),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage('مبلغ برگشتی با مبلغ فاکتور همخوانی ندارد.');

        $driver->amount(1000)->verify();
    }

    public function testVerifyFailsWithTheTranslatedResultOfTheGateway(): void
    {
        $this->fakeRequest(['Status' => 2, 'Token' => 'token-1', 'RefNum' => 'reference-1']);

        $driver = $this->driver([], (new Invoice)->transactionId('token-1'));
        $this->fakeHttp($driver, [$this->jsonResponse(['ResultCode' => -1])]);

        $this->expectException(InvalidPaymentException::class);

        $driver->amount(1000)->verify();
    }

    #[DataProvider('verificationResults')]
    public function testVerifyFailsWithTheMessageOfTheResultCode(int $resultCode, string $message): void
    {
        $this->fakeRequest(['Status' => 2, 'Token' => 'token-1', 'RefNum' => 'reference-1']);

        $driver = $this->driver([], (new Invoice)->transactionId('token-1'));
        $this->fakeHttp($driver, [$this->jsonResponse(['ResultCode' => $resultCode, 'Success' => false])]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionMessage($message);
        $this->expectExceptionCode($resultCode);

        $driver->amount(1000)->verify();
    }

    public static function verificationResults(): array
    {
        return [
            'not found' => [-2, 'تراکنش یافت نشد.'],
            'duplicate request' => [2, 'درخواست تکراری می باشد.'],
            'reversed' => [5, 'تراکنش برگشت خورده می باشد.'],
            'terminal disabled' => [-104, 'ترمینال ارسالی غیرفعال می باشد.'],
            'terminal not found' => [-105, 'ترمینال ارسالی در سیستم موجود نمی باشد.'],
            'ip address not allowed' => [-106, 'آدرس آی پی درخواستی غیر مجاز می باشد.'],
        ];
    }
}
