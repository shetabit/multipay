<?php

namespace Shetabit\Multipay\Drivers\IranDargah;

use GuzzleHttp\Client;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;

class IranDargah extends Driver
{
    use HasIranCurrency;

    public const string PURCHASE_URL = '/payment';
    public const string PAYMENT_URL = '/ird/startpay/';
    public const string VERIFICATION_URL = '/verification';

    /**
     * HTTP Client.
     */
    protected Client $client;

    /**
     * IranDargah constructor.
     * Construct the class with the relevant settings.
     *
     * @param $settings
     */
    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object) $settings;
        $this->client = new Client();
    }

    /**
     * Retrieve data from details using its name.
     *
     * @return string
     */
    private function extractDetails(string $name) : mixed
    {
        return empty($this->invoice->getDetails()[$name]) ? null : $this->invoice->getDetails()[$name];
    }

    /**
     * Purchase Invoice.
     *
     * @return string
     *
     * @throws PurchaseFailedException
     */
    public function purchase(): string|int|null
    {
        $data = [
            'merchantID' => $this->settings->merchantId,
            'amount' => $this->getInvoiceAmount(),
            'callbackURL' => $this->settings->callbackUrl,
            'orderId' => $this->invoice->getUuid(),
            'cardNumber' => $this->extractDetails('cardNumber'),
            'mobile' => $this->extractDetails('mobile'),
            'description' => $this->extractDetails('description'),
        ];

        $response = $this->client->request(
            'POST',
            $this->getPurchaseUrl(),
            [
                'form_params' => $data,
                'http_errors' => false,
            ]
        );

        $body = json_decode($response->getBody()->getContents(), true);

        if ($body['status'] != 200) {
            throw new PurchaseFailedException($this->translateStatus($body['status']), $body['status']);
        }

        $this->invoice->transactionId($body['authority']);

        // return the transaction's id
        return $this->invoice->getTransactionId();
    }

    /**
     * Pay the Invoice
     */
    public function pay(): RedirectionForm
    {
        $payUrl = $this->getPaymentUrl() . $this->invoice->getTransactionId();

        return $this->redirectWithForm($payUrl, [], 'GET');
    }

    /**
     * Verify payment
     *
     *
     * @throws InvalidPaymentException
     */
    public function verify(): ReceiptInterface
    {
        $paymentCode = $this->getRequest()->input('code');

        if ($paymentCode != 100) {
            throw new InvalidPaymentException($this->translateStatus($paymentCode), $paymentCode);
        }

        $data = [
            'merchantID' => $this->settings->merchantId,
            'authority' => $this->invoice->getTransactionId() ?? $this->getRequest()->input('authority'),
            'amount' => $this->getInvoiceAmount(),
            'orderId' => $this->getRequest()->input('orderId'),
        ];

        $response = $this->client->request(
            'POST',
            $this->getVerificationUrl(),
            [
                'json' => $data,
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'http_errors' => false,
            ]
        );

        $body = json_decode($response->getBody()->getContents(), true);

        if ($body['status'] != 100) {
            throw new InvalidPaymentException($this->translateStatus($body['status']), $body['status']);
        }

        $refId = $body['refId'];
        $receipt =  $this->createReceipt($refId);

        $receipt->detail([
            'message' => $body['message'],
            'status' => $body['status'],
            'refId' => $refId,
            'orderId' => $body['orderId'],
            'cardNumber' => $body['cardNumber'],
        ]);

        return $receipt;
    }

    /**
     * Generate the payment's receipt
     *
     * @param $referenceId
     */
    protected function createReceipt(string|int $referenceId): Receipt
    {
        return new Receipt('irandargah', $referenceId);
    }

    /**
     * Retrieve invoice amount
     */
    protected function getInvoiceAmount(): int|float
    {
        return $this->convertAmountToRial($this->invoice->getAmount());
    }

    /**
     * Retrieve purchase url
     */
    protected function getPurchaseUrl(): string
    {
        return $this->buildUrl(self::PURCHASE_URL);
    }

    /**
     * Retrieve Payment url
     */
    protected function getPaymentUrl(): string
    {
        return $this->buildUrl(self::PAYMENT_URL);
    }

    /**
     * Retrieve verification url
     */
    protected function getVerificationUrl(): string
    {
        return $this->buildUrl(self::VERIFICATION_URL);
    }

    /**
     * Combine the active base url with a relative endpoint path.
     */
    protected function buildUrl(string $path): string
    {
        $baseUrl = $this->isSandboxMode()
            ? $this->settings->sandboxBaseUrl
            : $this->settings->normalBaseUrl;

        return rtrim($baseUrl, '/') . $path;
    }

    /**
     * Retrieve payment in sandbox mode?
     */
    protected function isSandboxMode() : bool
    {
        return $this->settings->sandbox;
    }

    /**
     * Convert status to a readable message.
     *
     * @param $status
     */
    private function translateStatus(int|string|null $status): string
    {
        $translations = [
            '100' => 'تراکنش با موفقیت انجام ‌شده‌ است',
            '101' => 'تراکنش قبلا وریفای شده است',
            '200' => 'اتصال به درگاه بانک با موفقیت انجام ‌شده است',
            '201' => 'در حال پرداخت در درگاه بانک',
            '403' => 'کد مرچنت صحیح نمی‌باشد',
            '404' => 'تراکنش یافت نشد',
            '-1' => 'کاربر از انجام تراکنش منصرف‌ شده است',
            '-2' => 'اطلاعات ارسالی صحیح نمی‌باشد',
            '-10' => 'مبلغ تراکنش کمتر از ۱۰،۰۰۰ ریال است',
            '-11' => 'مبلغ تراکنش با مبلغ پرداخت، یکسان نیست. مبلغ برگشت خورد',
            '-12' => 'شماره کارتی که با آن، تراکنش انجام ‌شده است با شماره کارت ارسالی، مغایرت دارد. مبلغ برگشت خورد',
            '-13' => 'تراکنش تکراری است',
            '-20' => 'شناسه تراکنش یافت‌ نشد',
            '-21' => 'مدت زمان مجاز، جهت ارسال به بانک گذشته‌است',
            '-22' => 'تراکنش برای بانک ارسال شده است',
            '-23' => 'خطا در اتصال به درگاه بانک',
            '-30' => 'اشکالی در فرایند پرداخت ایجاد ‌شده است. مبلغ برگشت خورد',
            '-31' => 'خطای ناشناخته',
        ];

        $unknownError = 'خطای ناشناخته رخ داده است. در صورت کسر مبلغ از حساب حداکثر پس از 72 ساعت به حسابتان برمیگردد';

        return array_key_exists($status, $translations) ? $translations[$status] : $unknownError;
    }
}
