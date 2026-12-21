<?php

namespace Shetabit\Multipay\Drivers\Zibal;

use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PreviouslyVerifiedException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;

class Zibal extends Driver
{
    use HasIranCurrency;

    public const string PURCHASE_URL = '/v1/request';
    public const string PAYMENT_URL = '/start/';
    public const string VERIFICATION_URL = '/v1/verify';

    public Client $client;
    /**
     * Zibal constructor.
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
     * Purchase Invoice.
     *
     * @return string
     *
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function purchase(): string|int|null
    {
        $mobile = $this->invoice->getDetail('phone')
            ?? $this->invoice->getDetail('cellphone')
            ?? $this->invoice->getDetail('mobile');

        $orderId = $this->invoice->getDetail('orderId')
            ?? $this->invoice->getDetail('order_id')
            ?? $this->invoice->getUuid();

        $data = [
            'callbackUrl' => $this->settings->callbackUrl,
            'merchant' => $this->settings->merchantId,
            'amount' => $this->convertAmountToRial($this->invoice->getAmount()),
            'description' => $this->invoice->getDetail('description') ?? $this->settings->description,
            'mobile' => $mobile,
            'orderId' => $orderId
        ];

        /**
         * can pass optionalField in the invoice's details,
         * and it will be merged with the data
         *
         * supported optionalFields:
         * - allowedCards
         * - ledgerId
         * - nationalCode
         * - checkMobileWithCard
         * - percentMode
         * - feeMode
         * - multiplexingInfos
         *
         * @see https://help.zibal.ir/IPG/API/#request
         */
        if (!is_null($optionalField = $this->invoice->getDetail('optionalField')) && is_array($optionalField)) {
            $data = array_merge($data, $optionalField);
        }

        $response = $this
            ->client
            ->request(
                'POST',
                $this->buildUrl(self::PURCHASE_URL),
                [
                    RequestOptions::BODY => json_encode($data),
                    RequestOptions::HEADERS => [
                        'Content-Type' => 'application/json',
                        ...(($this->settings->referer ?? null) === null ? [] : [
                            'Referer' => $this->settings->referer,
                        ]),
                    ],
                    RequestOptions::HTTP_ERRORS => false,
                ]
            );


        $body = json_decode($response->getBody()->getContents(), true);
        if ($response->getStatusCode() !== 200) {
            // connection error
            $message = $body['message'] ?? 'خطا در هنگام درخواست برای پرداخت رخ داده است.';
            throw new PurchaseFailedException($message, (int) $response->getStatusCode());
        }

        if ($body['result'] != 100) {
            // gateway errors
            throw new PurchaseFailedException($this->translateStatus($body['result']), $body['result']);
        }

        $this->invoice->transactionId($body['trackId']);
        // return the transaction's id
        return $this->invoice->getTransactionId();
    }

    /**
     * Pay the Invoice
     */
    public function pay(): RedirectionForm
    {
        $payUrl = $this->buildUrl(self::PAYMENT_URL) . $this->invoice->getTransactionId();

        if (strtolower($this->settings->mode) === 'direct') {
            $payUrl .= '/direct';
        }

        return $this->redirectWithForm($payUrl, [], 'GET');
    }

    /**
     * Verify payment
     *
     *
     * @throws InvalidPaymentException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function verify(): ReceiptInterface
    {
        if (!is_null($successFlag = $this->getRequest()->input('success')) && !in_array($successFlag, [1, 2])) {
            $status = $this->getRequest()->input('status');

            throw new InvalidPaymentException($this->translateStatus($status), $status);
        }

        //start verification
        $data = [
            'merchant' => $this->settings->merchantId,
            'trackId' => (int) ($this->invoice->getTransactionId() ?? $this->getRequest()->input('trackId')),
        ];

        $response = $this->client->request(
            'POST',
            $this->buildUrl(self::VERIFICATION_URL),
            [
                RequestOptions::BODY => json_encode($data),
                RequestOptions::HEADERS => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    ...(($this->settings->referer ?? null) === null ? [] : [
                        'Referer' => $this->settings->referer,
                    ]),
                ],
                RequestOptions::HTTP_ERRORS => false,
            ]
        );

        $body = json_decode($response->getBody()->getContents(), true);
        if ($response->getStatusCode() !== 200) {
            // connection error
            $message = $body['message'] ?? 'خطا در هنگام وریفای تراکنش رخ داده است.';
            throw new InvalidPaymentException($message, (int) $response->getStatusCode());
        }
        if ($body['result'] == 201) {
            // transaction has been verified before
            throw new PreviouslyVerifiedException($this->translateStatus($body['result']), $body['result']);
        }

        if ($body['result'] != 100) {
            // gateway errors
            throw new InvalidPaymentException($this->translateStatus($body['result']), $body['result']);
        }

        return new Receipt('Zibal', $body['refNumber'])->detail($body);
    }

    /**
     * Combine the configured base url with a relative endpoint path.
     */
    protected function buildUrl(string $path): string
    {
        return rtrim($this->settings->normalBaseUrl, '/') . $path;
    }

    private function translateStatus(int|string|null $status): string
    {
        $translations = [
            -2 => 'خطای داخلی',
            -1 => 'در انتظار پردخت',
            2 => 'پرداخت شده - تاییدنشده',
            3 => 'تراکنش توسط کاربر لغو شد.',
            4 => 'شماره کارت نامعتبر می‌باشد.',
            5 => 'موجودی حساب کافی نمی‌باشد.',
            6 => 'رمز واردشده اشتباه می‌باشد.',
            7 => 'تعداد درخواست‌ها بیش از حد مجاز می‌باشد.',
            8 => 'تعداد پرداخت اینترنتی روزانه بیش از حد مجاز می‌باشد.',
            9 => 'مبلغ پرداخت اینترنتی روزانه بیش از حد مجاز می‌باشد.',
            10 => 'صادرکننده‌ی کارت نامعتبر می‌باشد.',
            11 => '‌خطای سوییچ',
            12 => 'کارت قابل دسترسی نمی‌باشد.',
            15 => 'تراکنش استرداد شده',
            16 => 'تراکنش در حال استرداد',
            18 => 'تراکنش ریورس شده',
            102 => 'merchantیافت نشد.',
            103 => 'merchantغیرفعال',
            104 => 'merchantنامعتبر',
            105 => 'amountبایستی بزرگتر از 1,000 ریال باشد.',
            106 => 'callbackUrlنامعتبر می‌باشد. (شروع با http و یا https)',
            113 => 'amountمبلغ تراکنش از سقف میزان تراکنش بیشتر است.',
            114 => 'کدملی ارسالی نامعتبر است.',
            201 => 'قبلا تایید شده',
            202 => 'سفارش پرداخت نشده یا ناموفق بوده است.',
            203 => 'trackId نامعتبر می‌باشد.',
        ];

        $unknownError = 'خطای ناشناخته ای رخ داده است.';

        return array_key_exists($status, $translations) ? $translations[$status] : $unknownError;
    }
}
