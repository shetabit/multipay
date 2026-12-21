<?php

namespace Shetabit\Multipay\Drivers\Zarinpal;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use RecursiveArrayIterator;
use RecursiveIteratorIterator;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Contracts\DriverInterface;
use Shetabit\Multipay\Contracts\Inquirable;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Contracts\Refundable;
use Shetabit\Multipay\Drivers\Zarinpal\Strategies\Normal;
use Shetabit\Multipay\Drivers\Zarinpal\Strategies\Sandbox;
use Shetabit\Multipay\Drivers\Zarinpal\Strategies\Zaringate;
use Shetabit\Multipay\Exceptions\DriverNotFoundException;
use Shetabit\Multipay\Inquiry;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Request;

class Zarinpal extends Driver implements Inquirable, Refundable
{
    public const string PURCHASE_URL = '/pg/v4/payment/request.json';
    public const string PAYMENT_URL = '/pg/StartPay/';
    public const string VERIFICATION_URL = '/pg/v4/payment/verify.json';
    public const string INQUIRY_URL = '/pg/v4/payment/inquiry.json';
    public const string REVERSE_URL = '/pg/v4/payment/reverse.json';
    public const string ZARINGATE_WSDL_URL = '/pg/services/WebGate/wsdl';
    public const string ZARINGATE_PAYMENT_URL = '/pg/StartPay/:authority/ZarinGate';

    /**
     * Default fallback message for unknown gateway errors.
     */
    public const string UNKNOWN_PAYMENT_ERROR = 'خطای ناشناخته رخ داده است. '
        . 'در صورت کسر مبلغ از حساب حداکثر پس از 72 ساعت به حسابتان برمیگردد';

    /**
     * Gateway status code translations.
     *
     * @var array<int, string>
     */
    private const array STATUS_MESSAGES = [
        '100' => 'تراکنش با موفقیت انجام گردید',
        '101' => 'عمليات پرداخت موفق بوده و قبلا عملیات وریفای تراكنش انجام شده است',
        '-9' => 'خطای اعتبار سنجی - مقادیر ورودی ها را کنترل کنید!',
        '-10' => 'ای پی و يا مرچنت كد پذيرنده صحيح نمی باشد',
        '-11' => 'مرچنت کد فعال نیست لطفا با تیم پشتیبانی ما تماس بگیرید',
        '-12' => 'تلاش بیش از حد در یک بازه زمانی کوتاه',
        '-15' => 'ترمینال شما به حالت تعلیق در آمده با تیم پشتیبانی تماس بگیرید',
        '-16' => 'سطح تاييد پذيرنده پايين تر از سطح نقره ای می باشد',
        '-18' => 'دامنه callback با دامنه ثبت شده یکسان نمی باشد',
        '-30' => 'اجازه دسترسی به تسویه اشتراکی شناور ندارید',
        '-31' => 'حساب بانکی تسویه را به پنل اضافه کنید مقادیر وارد شده برای تسهیم صحيح نمی باشد',
        '-32' => 'مقادیر وارد شده برای تسهیم صحيح نمی باشد',
        '-33' => 'درصد های وارد شده صحيح نمی باشد',
        '-34' => 'مبلغ از کل تراکنش بیشتر است',
        '-35' => 'تعداد افراد دریافت کننده تسهیم بیش از حد مجاز است',
        '-39' => 'Wages خطا دارد',
        '-40' => 'پارامترهای اضافی نامعتبر، expire_in معتبر نیست',
        '-50' => 'مبلغ پرداخت شده با مقدار مبلغ در وریفای متفاوت است',
        '-51' => 'پرداخت ناموفق',
        '-52' => 'خطای غیر منتظره با پشتیبانی تماس بگیرید',
        '-53' => 'اتوریتی برای این مرچنت کد نیست',
        '-54' => 'اتوریتی نامعتبر است',
        '-60' => 'امکان ریورس کردن تراکنش با بانک وجود ندارد',
        '-61' => 'تراکنش موفق نیست یا قبلا ریورس شده است',
        '-62' => 'آی پی سرور برای درگاه تنظیم نشده است',
        '-63' => 'حداکثر زمان (30 دقیقه) برای ریورس کردن این تراکنش منقضی شده است',
    ];

    /**
     * Strategies map.
     */
    public const array STRATEGIES = [
        'normal' => Normal::class,
        'sandbox' => Sandbox::class,
        'zaringate' => Zaringate::class,
    ];

    /**
     * Current strategy instance.
     */
    protected DriverInterface $strategy;

    /**
     * HTTP client of the inquiry and reverse, which use the REST api in every mode.
     */
    protected Client $client;

    /**
     * Zarinpal constructor.
     * Construct the class with the relevant settings.
     *
     * @param $settings
     */
    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice = $invoice;
        $this->settings = (object) $settings;
        $this->strategy = $this->getFreshStrategyInstance($this->invoice, $this->settings);
        $this->client = new Client();
    }

    /**
     * Purchase Invoice.
     *
     * @return string
     *
     * @throws PurchaseFailedException
     * @throws \SoapFault
     */
    public function purchase() : string|int|null
    {
        return $this->strategy->purchase();
    }

    /**
     * Pay the Invoice
     */
    public function pay() : RedirectionForm
    {
        return $this->strategy->pay();
    }

    /**
     * Verify payment
     *
     *
     * @throws InvalidPaymentException
     * @throws \SoapFault
     */
    public function verify() : ReceiptInterface
    {
        return $this->strategy->verify();
    }

    /**
     * Set the request the gateway sent the payer back with, for the strategy that verifies it too.
     */
    public function request(Request $request) : static
    {
        $this->strategy->request($request);

        return parent::request($request);
    }

    /**
     * Ask the gateway for the state of the payment, which never replaces verify().
     *
     * @throws InvalidPaymentException
     */
    public function inquiry(): Inquiry
    {
        $authority = $this->invoice->getTransactionId();

        if ($authority === null || $authority === '') {
            throw new InvalidPaymentException('The transaction id of the payment is missing.');
        }

        $data = $this->call($this->getInquiryUrl(), $authority);

        $status = match ($data['status'] ?? null) {
            'VERIFIED' => PaymentStatus::SETTLED,
            'PAID' => PaymentStatus::PAID,
            'IN_BANK' => PaymentStatus::PENDING,
            'FAILED' => PaymentStatus::FAILED,
            'REVERSED' => PaymentStatus::REFUNDED,
            default => PaymentStatus::UNKNOWN,
        };

        return new Inquiry('zarinpal', $status)->detail($data);
    }

    /**
     * Give the whole payment back, with a reverse that the gateway allows within 30 minutes of the payment.
     *
     * @throws InvalidRefundException
     */
    public function refund(int|float|null $amount = null): ReceiptInterface
    {
        $this->requireWholeRefund($amount);

        $authority = $this->invoice->getTransactionId();

        if ($authority === null || $authority === '') {
            throw new InvalidRefundException('The transaction id of the payment is missing.');
        }

        $answer = $this->call($this->getReverseUrl(), $authority, InvalidRefundException::class);

        return new Receipt('zarinpal', $authority)->detail($answer);
    }

    /**
     * Zarinpal only reverses a payment as a whole.
     */
    public static function supportsPartialRefunds(): bool
    {
        return false;
    }

    /**
     * Get zarinpal payment's strategy according to config's mode.
     *
     * @param $settings
     */
    protected function getFreshStrategyInstance(Invoice $invoice, array|object $settings) : DriverInterface
    {
        $strategy = static::STRATEGIES[$this->getMode()] ?? null;

        if (! $strategy) {
            $this->strategyNotFound();
        }

        return new $strategy($invoice, $settings);
    }

    protected function strategyNotFound(): never
    {
        $message = sprintf(
            'Zarinpal payment mode not found (check your settings), valid modes are: %s',
            implode(',', array_keys(static::STRATEGIES))
        );

        throw new DriverNotFoundException($message);
    }

    /**
     * Retrieve payment mode.
     */
    protected function getMode() : string
    {
        return strtolower($this->settings->mode);
    }

    /**
     * Retrieve inquiry url, the one of the normal api in every mode but sandbox.
     */
    protected function getInquiryUrl(): string
    {
        return self::buildUrl($this->getApiBaseUrl(), self::INQUIRY_URL);
    }

    /**
     * Retrieve reverse url, the one of the normal api in every mode but sandbox.
     */
    protected function getReverseUrl(): string
    {
        return self::buildUrl($this->getApiBaseUrl(), self::REVERSE_URL);
    }

    /**
     * Retrieve the REST API base url for the current mode.
     */
    protected function getApiBaseUrl(): string
    {
        return $this->getMode() === 'sandbox'
            ? $this->settings->sandboxBaseUrl
            : $this->settings->normalBaseUrl;
    }

    /**
     * Combine a configured base url with a relative endpoint path.
     */
    public static function buildUrl(string $baseUrl, string $path): string
    {
        return rtrim($baseUrl, '/') . $path;
    }

    /**
     * Send the authority of the payment to the given url, and retrieve the data of the answer.
     *
     * @param class-string<InvalidPaymentException> $exception thrown when the request fails
     *
     * @throws InvalidPaymentException
     */
    private function call(string $url, string|int $authority, string $exception = InvalidPaymentException::class): array
    {
        try {
            $response = $this->client->request('POST', $url, [
                'json' => [
                    'merchant_id' => $this->settings->merchantId,
                    'authority' => (string) $authority,
                ],
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
                'http_errors' => false,
            ]);
        } catch (GuzzleException $guzzleException) {
            throw new $exception('خطا در ارتباط با درگاه زرین پال', 0, $guzzleException);
        }

        $answer = json_decode($response->getBody()->getContents(), true);

        if (!empty($answer['errors']) || ($answer['data']['code'] ?? null) !== 100) {
            $code = $this->errorCode($answer);

            throw new $exception(self::translateStatus($code), $code);
        }

        return $answer['data'];
    }

    /**
     * Find the code of the error in a failed answer of the gateway.
     */
    private function errorCode(mixed $answer): int
    {
        $errors = $answer['errors'] ?? null;

        if (isset($errors['code'])) {
            return (int) $errors['code'];
        }

        // a validation error lists its code after its message: {"authority": ["Invalid authority.", "-54"]}
        if (is_array($errors)) {
            foreach (new RecursiveIteratorIterator(new RecursiveArrayIterator($errors)) as $value) {
                if (is_numeric($value)) {
                    return (int) $value;
                }
            }
        }

        return (int) ($answer['data']['code'] ?? 0);
    }

    /**
     * Convert a gateway status code to a readable message.
     */
    public static function translateStatus(
        int|string|null $status,
        string $default = 'خطای ناشناخته رخ داده است'
    ): string {
        return self::STATUS_MESSAGES[(int) $status] ?? $default;
    }
}
