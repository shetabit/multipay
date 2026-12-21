<?php

namespace Shetabit\Multipay\Tests\Drivers;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Drivers\Zarinpal\Strategies\Normal;
use Shetabit\Multipay\Drivers\Zarinpal\Strategies\Sandbox;
use Shetabit\Multipay\Drivers\Zarinpal\Strategies\Zaringate;
use Shetabit\Multipay\Drivers\Zarinpal\Zarinpal;
use Shetabit\Multipay\Exceptions\DriverNotFoundException;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Request as CallbackRequest;
use ReflectionProperty;
use Shetabit\Multipay\Constants\IranCurrency;

class ZarinpalTest extends DriverTestCase
{
    protected function driverName() : string
    {
        return 'zarinpal';
    }

    protected function driverClass() : string
    {
        return Zarinpal::class;
    }

    /**
     * The strategy purchases and verifies, the driver itself inquires and refunds, so both get the fake client.
     */
    protected function fakeHttp(Driver $driver, array $responses, array $clientOptions = []) : void
    {
        parent::fakeHttp($driver, $responses, $clientOptions);

        $strategy = new ReflectionProperty($driver, 'strategy')->getValue($driver);

        // the soap client of zaringate can not be replaced
        if (property_exists($strategy, 'client')) {
            $client = new ReflectionProperty($driver, 'client')->getValue($driver);

            new ReflectionProperty($strategy, 'client')->setValue($strategy, $client);
        }
    }

    public function testItUsesTheStrategyOfTheConfiguredMode(): void
    {
        $strategies = ['normal' => Normal::class, 'sandbox' => Sandbox::class, 'zaringate' => Zaringate::class];

        foreach ($strategies as $mode => $strategy) {
            $driver = $this->driver(['mode' => $mode]);

            $this->assertInstanceOf(
                $strategy,
                new ReflectionProperty($driver, 'strategy')->getValue($driver),
                "Mode [$mode] should use ".$strategy
            );
        }
    }

    public function testItRefusesAnUnknownMode(): void
    {
        $this->expectException(DriverNotFoundException::class);
        $this->expectExceptionMessage('Zarinpal payment mode not found (check your settings)');

        $this->driver(['mode' => 'unknown']);
    }

    public function testPurchaseReturnsTheAuthorityOfTheGateway(): void
    {
        $driver = $this->driver(['merchantId' => 'zarinpal-merchant']);
        $this->fakeHttp($driver, [
            $this->jsonResponse(['data' => ['code' => 100, 'authority' => 'authority-1'], 'errors' => []]),
        ]);

        $this->assertSame('authority-1', $driver->amount(1000)->purchase());
        $this->assertSame('authority-1', $driver->getInvoice()->getTransactionId());
        $this->assertRequestedUrl($this->settings()['normalBaseUrl'].Zarinpal::PURCHASE_URL);

        $body = $this->requestJson();

        $this->assertSame('zarinpal-merchant', $body['merchant_id']);
        $this->assertSame('IRR', $body['currency']);
        $this->assertSame($this->settings()['callbackUrl'], $body['callback_url']);
    }

    public function testPurchaseSendsTheAmountInRial(): void
    {
        $driver = $this->driver(['currency' => IranCurrency::TOMAN]);
        $this->fakeHttp($driver, [
            $this->jsonResponse(['data' => ['code' => 100, 'authority' => 'authority-1'], 'errors' => []]),
        ]);

        $driver->amount(1000)->purchase();

        $this->assertSame(10000, $this->requestJson()['amount']);
    }

    public function testPurchaseSendsTheContactDetailsAsMetadata(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->jsonResponse(['data' => ['code' => 100, 'authority' => 'authority-1'], 'errors' => []]),
        ]);

        $driver->detail(['mobile' => '09120000000', 'email' => 'john@example.com'])->amount(1000)->purchase();

        $this->assertSame(
            ['mobile' => '09120000000', 'email' => 'john@example.com'],
            $this->requestJson()['metadata']
        );
    }

    public function testPurchaseFailsWithTheTranslatedErrorOfTheGateway(): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, [$this->jsonResponse(['errors' => ['code' => -9], 'data' => []])]);

        $this->expectException(PurchaseFailedException::class);

        $driver->amount(1000)->purchase();
    }

    public function testPurchaseUsesTheSandboxInSandboxMode(): void
    {
        $driver = $this->driver(['mode' => 'sandbox']);
        $this->fakeHttp($driver, [
            $this->jsonResponse(['data' => ['code' => 100, 'authority' => 'authority-1'], 'errors' => []]),
        ]);

        $driver->amount(1000)->purchase();

        $this->assertRequestedUrl($this->settings()['sandboxBaseUrl'].Zarinpal::PURCHASE_URL);
    }

    #[DataProvider('failedPurchaseResponses')]
    public function testPurchaseFailuresUseThePurchaseException(string $mode, string $body, int $code): void
    {
        $driver = $this->driver(['mode' => $mode]);
        $this->fakeHttp($driver, [$this->response($body, 503)]);

        $this->expectException(PurchaseFailedException::class);
        $this->expectExceptionCode($code);

        $driver->amount(1000)->purchase();
    }

    public static function failedPurchaseResponses(): array
    {
        $cases = [
            'gateway error' => ['{"data":[],"errors":{"code":-9}}', -9],
            'error in data' => ['{"data":{"code":-9},"errors":[]}', -9],
            'empty data' => ['{"data":[],"errors":[]}', 0],
            'missing code' => ['{"data":{"message":"Unavailable"},"errors":[]}', 0],
            'empty response' => ['', 0],
            'non-json response' => ['<html>Service unavailable</html>', 0],
        ];
        $responses = [];

        foreach (['normal', 'sandbox'] as $mode) {
            foreach ($cases as $name => [$body, $code]) {
                $responses[$mode.' '.$name] = [$mode, $body, $code];
            }
        }

        return $responses;
    }

    public function testPayRedirectsToTheGatewayWithTheAuthority(): void
    {
        $invoice = (new Invoice)->transactionId('authority-1');
        $form = $this->driver([], $invoice)->pay();

        $this->assertSame($this->settings()['normalBaseUrl'].Zarinpal::PAYMENT_URL.'authority-1', $form->getAction());
        $this->assertSame('GET', $form->getMethod());
    }

    public function testPayRedirectsToTheSandboxInSandboxMode(): void
    {
        $invoice = (new Invoice)->transactionId('authority-1');
        $form = $this->driver(['mode' => 'sandbox'], $invoice)->pay();

        $this->assertSame($this->settings()['sandboxBaseUrl'].Zarinpal::PAYMENT_URL.'authority-1', $form->getAction());
    }

    public function testPayPutsTheAuthorityIntoTheZaringateUrl(): void
    {
        $invoice = (new Invoice)->transactionId('authority-1');
        $form = $this->driver(['mode' => 'zaringate'], $invoice)->pay();

        $this->assertSame(
            str_replace(
                ':authority',
                'authority-1',
                $this->settings()['normalBaseUrl'].Zarinpal::ZARINGATE_PAYMENT_URL
            ),
            $form->getAction()
        );
    }

    public function testVerifyReturnsAReceipt(): void
    {
        $invoice = (new Invoice)->transactionId('authority-1');
        $driver = $this->driver(['merchantId' => 'zarinpal-merchant', 'currency' => IranCurrency::TOMAN], $invoice);
        $this->fakeHttp($driver, [
            $this->jsonResponse([
                'data' => [
                    'code' => 100,
                    'ref_id' => 'reference-1',
                    'message' => 'Paid',
                    'card_pan' => '6037****1234',
                    'card_hash' => 'the-hash',
                    'fee_type' => 'Merchant',
                    'fee' => 0,
                ],
                'errors' => [],
            ]),
        ]);

        $receipt = $driver->amount(1000)->verify();

        $this->assertSame('zarinpal', $receipt->getDriver());
        $this->assertSame('reference-1', $receipt->getReferenceId());
        $this->assertSame(100, $receipt->getDetail('code'));
        $this->assertSame('6037****1234', $receipt->getDetail('card_pan'));
        $this->assertRequestedUrl($this->settings()['normalBaseUrl'].Zarinpal::VERIFICATION_URL);

        $body = $this->requestJson();

        $this->assertSame('authority-1', $body['authority']);
        $this->assertSame(10000, $body['amount']);
    }

    public function testVerifyAcceptsAnAlreadyVerifiedTransaction(): void
    {
        $invoice = (new Invoice)->transactionId('authority-1');
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [
            $this->jsonResponse(['data' => ['code' => 101, 'ref_id' => 'reference-1'], 'errors' => []]),
        ]);

        $this->assertSame('reference-1', $driver->amount(1000)->verify()->getReferenceId());
    }

    public function testVerifyFallsBackToTheAuthorityOfTheCallback(): void
    {
        $this->fakeRequest(['Authority' => 'authority-from-callback']);

        $driver = $this->driver();
        $this->fakeHttp($driver, [
            $this->jsonResponse(['data' => ['code' => 100, 'ref_id' => 'reference-1'], 'errors' => []]),
        ]);

        $driver->amount(1000)->verify();

        $this->assertSame('authority-from-callback', $this->requestJson()['authority']);
    }

    public function testTheStrategyVerifiesWithTheGivenRequest(): void
    {
        $this->fakeRequest(['Authority' => 'authority-from-the-super-globals']);

        $driver = $this->driver()->request(new CallbackRequest(['Authority' => 'authority-from-the-request']));
        $this->fakeHttp($driver, [
            $this->jsonResponse(['data' => ['code' => 100, 'ref_id' => 'reference-1'], 'errors' => []]),
        ]);

        $driver->amount(1000)->verify();

        $this->assertSame('authority-from-the-request', $this->requestJson()['authority']);
    }

    public function testVerifyFailsWithTheTranslatedErrorOfTheGateway(): void
    {
        $invoice = (new Invoice)->transactionId('authority-1');
        $driver = $this->driver([], $invoice);
        $this->fakeHttp($driver, [$this->jsonResponse(['data' => [], 'errors' => ['code' => -51]])]);

        $this->expectException(InvalidPaymentException::class);

        $driver->amount(1000)->verify();
    }

    #[DataProvider('paymentStatuses')]
    public function testInquiryNormalizesTheStatusOfThePayment(string $paymentStatus, PaymentStatus $status): void
    {
        $data = ['status' => $paymentStatus, 'code' => 100, 'message' => 'Success'];
        $driver = $this->driver([], new Invoice()->transactionId('authority-1'));
        $this->fakeHttp($driver, [$this->jsonResponse(['data' => $data, 'errors' => []])]);

        $inquiry = $driver->inquiry();

        $this->assertSame('zarinpal', $inquiry->getDriver());
        $this->assertSame($status, $inquiry->getStatus());
        $this->assertSame($data, $inquiry->getDetails());
    }

    public static function paymentStatuses(): array
    {
        return [
            'verified, which completes it' => ['VERIFIED', PaymentStatus::SETTLED],
            'paid' => ['PAID', PaymentStatus::PAID],
            'in bank' => ['IN_BANK', PaymentStatus::PENDING],
            'failed' => ['FAILED', PaymentStatus::FAILED],
            'reversed' => ['REVERSED', PaymentStatus::REFUNDED],
            'unknown' => ['SOMETHING-NEW', PaymentStatus::UNKNOWN],
        ];
    }

    #[DataProvider('urlsOfTheModes')]
    public function testItSendsTheAuthorityToTheUrlOfTheMode(string $operation, string $mode, string $url): void
    {
        $data = ['code' => 100, 'message' => 'Success', 'status' => 'PAID'];
        $invoice = new Invoice()->transactionId('authority-1');
        $driver = $this->driver(['mode' => $mode, 'merchantId' => 'zarinpal-merchant'], $invoice);
        $this->fakeHttp($driver, [$this->jsonResponse(['data' => $data, 'errors' => []])]);

        $driver->{$operation}();

        $this->assertSame(1, $this->requestCount());
        $this->assertSame('POST', $this->request()->getMethod());
        $this->assertRequestedUrl($url);
        $this->assertSame(['merchant_id' => 'zarinpal-merchant', 'authority' => 'authority-1'], $this->requestJson());
        $this->assertSame('application/json', $this->request()->getHeaderLine('Accept'));
        $this->assertSame('application/json', $this->request()->getHeaderLine('Content-Type'));
    }

    public static function urlsOfTheModes(): array
    {
        $normal = 'https://payment.zarinpal.com/pg/v4/payment/';
        $sandbox = 'https://sandbox.zarinpal.com/pg/v4/payment/';

        return [
            'inquiry in normal mode' => ['inquiry', 'normal', $normal.'inquiry.json'],
            'inquiry in sandbox mode' => ['inquiry', 'sandbox', $sandbox.'inquiry.json'],
            'inquiry in zaringate mode' => ['inquiry', 'zaringate', $normal.'inquiry.json'],
            'refund in normal mode' => ['refund', 'normal', $normal.'reverse.json'],
            'refund in sandbox mode' => ['refund', 'sandbox', $sandbox.'reverse.json'],
            'refund in zaringate mode' => ['refund', 'zaringate', $normal.'reverse.json'],
        ];
    }

    public function testACustomModeUsesTheUrlsOfTheNormalMode(): void
    {
        $invoice = new Invoice()->transactionId('authority-1');
        $driver = new class ($invoice, $this->settings(['mode' => 'custom'])) extends Zarinpal {
            public const array STRATEGIES = [...Zarinpal::STRATEGIES, 'custom' => Normal::class];
        };
        $this->fakeHttp($driver, [
            $this->jsonResponse(['data' => ['code' => 100, 'status' => 'PAID'], 'errors' => []]),
            $this->jsonResponse(['data' => ['code' => 100, 'message' => 'Reversed'], 'errors' => []]),
        ]);

        $driver->inquiry();
        $driver->refund();

        $this->assertRequestedUrl($this->settings()['normalBaseUrl'].Zarinpal::INQUIRY_URL);
        $this->assertRequestedUrl($this->settings()['normalBaseUrl'].Zarinpal::REVERSE_URL, 1);
    }

    public function testInquiryFailsWithTheTranslatedValidationErrorOfTheGateway(): void
    {
        $driver = $this->driver([], new Invoice()->transactionId('authority-1'));
        $this->fakeHttp($driver, [
            $this->jsonResponse(
                ['message' => 'Invalid authority', 'errors' => ['authority' => ['Invalid authority.', '-54']]],
                422
            ),
        ]);

        $this->expectException(InvalidPaymentException::class);
        $this->expectExceptionCode(-54);
        $this->expectExceptionMessage('اتوریتی نامعتبر است');

        $driver->inquiry();
    }

    public function testRefundReturnsAReceiptOfTheAuthority(): void
    {
        $driver = $this->driver([], new Invoice()->transactionId('authority-1'));
        $this->fakeHttp($driver, [
            $this->jsonResponse(['data' => ['code' => 100, 'message' => 'Reversed'], 'errors' => []]),
        ]);

        $receipt = $driver->refund();

        $this->assertSame('zarinpal', $receipt->getDriver());
        $this->assertSame('authority-1', $receipt->getReferenceId());
        $this->assertSame(['code' => 100, 'message' => 'Reversed'], $receipt->getDetails());
    }

    #[DataProvider('refundErrors')]
    public function testRefundFailsWithTheTranslatedErrorOfTheGateway(int $code, string $error, string $message): void
    {
        $errors = ['message' => $error, 'code' => $code, 'validations' => []];
        $driver = $this->driver([], new Invoice()->transactionId('authority-1'));
        $this->fakeHttp($driver, [$this->jsonResponse(['data' => [], 'errors' => $errors])]);

        $this->expectException(InvalidRefundException::class);
        $this->expectExceptionCode($code);
        $this->expectExceptionMessage($message);

        $driver->refund();
    }

    public static function refundErrors(): array
    {
        return [
            'not reversible' => [
                -60,
                'Session can not be reversed with bank.',
                'امکان ریورس کردن تراکنش با بانک وجود ندارد',
            ],
            'not successful' => [
                -61,
                'Session is not in success status.',
                'تراکنش موفق نیست یا قبلا ریورس شده است',
            ],
            'no server ip' => [
                -62,
                'Terminal ip limit must be active.',
                'آی پی سرور برای درگاه تنظیم نشده است',
            ],
            'expired' => [
                -63,
                'Maximum time for reverse this session is expired.',
                'حداکثر زمان (30 دقیقه) برای ریورس کردن این تراکنش منقضی شده است',
            ],
        ];
    }

    public function testARefundOfAPartOfThePaymentIsRefusedWithoutAskingTheGateway(): void
    {
        $driver = $this->driver([], new Invoice()->amount(1000)->transactionId('authority-1'));
        $this->fakeHttp($driver, []);

        try {
            $driver->refund(300);

            $this->fail('A part of the payment was refunded.');
        } catch (InvalidRefundException $exception) {
            $this->assertSame('The gateway can only refund the whole amount of the payment.', $exception->getMessage());
            $this->assertSame(0, $this->requestCount());
        }
    }

    #[DataProvider('operations')]
    public function testAnOperationNeedsTheAuthorityOfThePayment(string $operation, string $exception): void
    {
        $driver = $this->driver();
        $this->fakeHttp($driver, []);

        $this->expectException($exception);
        $this->expectExceptionMessage('The transaction id of the payment is missing.');

        try {
            $driver->{$operation}();
        } finally {
            $this->assertSame(0, $this->requestCount());
        }
    }

    #[DataProvider('operations')]
    public function testAnOperationFailsWhenTheGatewayIsNotReachable(string $operation, string $exception): void
    {
        $failure = new ConnectException('connection refused', new Request('POST', 'https://payment.zarinpal.com'));
        $driver = $this->driver([], new Invoice()->transactionId('authority-1'));
        $this->fakeHttp($driver, [$failure]);

        try {
            $driver->{$operation}();

            $this->fail('The operation did not fail.');
        } catch (InvalidPaymentException $thrown) {
            $this->assertInstanceOf($exception, $thrown);
            $this->assertSame('خطا در ارتباط با درگاه زرین پال', $thrown->getMessage());
            $this->assertSame($failure, $thrown->getPrevious());
        }
    }

    #[DataProvider('operations')]
    public function testAnOperationFailsOnAnUnknownAnswer(string $operation, string $exception): void
    {
        $driver = $this->driver([], new Invoice()->transactionId('authority-1'));
        $this->fakeHttp($driver, [$this->response('<html>Bad gateway</html>', 502)]);

        $this->expectException($exception);
        $this->expectExceptionCode(0);
        $this->expectExceptionMessage('خطای ناشناخته رخ داده است');

        $driver->{$operation}();
    }

    /**
     * The operations, with the exception each of them fails with.
     */
    public static function operations(): array
    {
        return [
            'inquiry' => ['inquiry', InvalidPaymentException::class],
            'refund' => ['refund', InvalidRefundException::class],
        ];
    }
}
