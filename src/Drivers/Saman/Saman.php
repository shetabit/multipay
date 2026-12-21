<?php

namespace Shetabit\Multipay\Drivers\Saman;

use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;
use SoapClient;

class Saman extends Driver
{
    use HasIranCurrency;

    public const string PURCHASE_URL = '/Payments/InitPayment.asmx?WSDL';
    public const string PAYMENT_URL = '/payment.aspx';
    public const string VERIFICATION_URL = '/payments/referencepayment.asmx?WSDL';

    /**
     * Saman constructor.
     * Construct the class with the relevant settings.
     *
     * @param $settings
     */
    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object)$settings;
    }

    /**
     * Purchase Invoice.
     *
     * @return string
     *
     * @throws PurchaseFailedException
     * @throws \SoapFault
     */
    public function purchase(): string|int|null
    {
        $data = [
            'MID' => $this->settings->merchantId,
            'ResNum' => $this->invoice->getUuid(),
            'Amount' => $this->convertAmountToRial($this->invoice->getAmount()),
            'CellNumber' => ''
        ];

        //set CellNumber for get user cards
        if (!empty($this->invoice->getDetails()['mobile'])) {
            $data['CellNumber'] = $this->invoice->getDetails()['mobile'];
        }

        $soap = $this->soapClient($this->buildUrl(self::PURCHASE_URL));

        $response = $soap->RequestToken($data['MID'], $data['ResNum'], $data['Amount'], $data['CellNumber']);

        $status = (int)$response;

        if ($status < 0) { // if something has done in a wrong way
            $this->purchaseFailed($response);
        }

        // pay() sends the token to the payment page
        $this->invoice->detail('token', $response);

        // the gateway sends the ResNum back to the callback, where verify() compares it
        $this->invoice->transactionId($data['ResNum']);

        // return the transaction's id
        return $this->invoice->getTransactionId();
    }

    /**
     * Pay the Invoice
     */
    public function pay(): RedirectionForm
    {
        $payUrl = $this->buildUrl(self::PAYMENT_URL);

        return $this->redirectWithForm(
            $payUrl,
            [
                'Token' => $this->invoice->getDetail('token'),
                'RedirectUrl' => $this->settings->callbackUrl,
            ],
            'POST'
        );
    }

    /**
     * Verify payment
     *
     *
     * @throws InvalidPaymentException
     * @throws \SoapFault
     */
    public function verify(): ReceiptInterface
    {
        $resNum = (string) $this->invoice->getTransactionId();

        if ($resNum === '') {
            throw new InvalidPaymentException('The transaction id of the payment is missing.');
        }

        // a callback of another purchase is refused before the gateway is asked
        if ($resNum !== (string) $this->getRequest()->input('ResNum')) {
            $this->notVerified(-101);
        }

        $data = [
            'RefNum' => $this->getRequest()->input('RefNum'),
            'merchantId' => $this->settings->merchantId,
            'password' => $this->settings->password,
        ];

        $soap = $this->soapClient($this->buildUrl(self::VERIFICATION_URL));
        $status = (int)$soap->VerifyTransaction($data['RefNum'], $data['merchantId']);

        if ($status < 0) {
            $this->notVerified($status);
        }

        $verifiedAmount = $status; // if status is bigger than 0 , it represents amount
        if ($verifiedAmount !== $this->convertAmountToRial($this->invoice->getAmount())) {
            $soap->reverseTransaction1($data['RefNum'], $data['merchantId'], $data['password'], $verifiedAmount);
            $status = -100;
            $this->notVerified($status);
        }

        $receipt =  $this->createReceipt($data['RefNum']);
        $receipt->detail([
            'traceNo' => $this->getRequest()->input('TraceNo'),
            'referenceNo' => $this->getRequest()->input('RRN'),
            'transactionId' => $this->getRequest()->input('RefNum'),
            'cardNo' => $this->getRequest()->input('SecurePan'),
        ]);

        return $receipt;
    }

    /**
     * Combine the configured base url with a relative endpoint path.
     */
    protected function buildUrl(string $path): string
    {
        return rtrim($this->settings->normalBaseUrl, '/') . $path;
    }

    /**
     * The soap client of the given web service.
     */
    protected function soapClient(string $wsdl): SoapClient
    {
        return new SoapClient(
            $wsdl,
            [
                'encoding'       => 'UTF-8',
                'cache_wsdl'     => WSDL_CACHE_NONE,
                'stream_context' => stream_context_create([
                    'ssl' => [
                        'ciphers' => 'DEFAULT:!DH',
                    ],
                ]),
            ]
        );
    }

    /**
     * Generate the payment's receipt
     *
     * @param $referenceId
     */
    protected function createReceipt(string|int $referenceId): Receipt
    {
        return new Receipt('saman', $referenceId);
    }

    /**
     * Trigger an exception
     *
     * @param $status
     *
     * @throws PurchaseFailedException
     */
    protected function purchaseFailed(int|string|null $status) : never
    {
        $translations = [
            -1 => ' تراکنش توسط خریدار کنسل شده است.',
            -6 => 'سند قابل برگشت کامل یافته است. یا خارج از زمان 30 دقیقه ارسال شده است.',
            -18 => 'IP Address فروشنده نا‌معتبر است.',
            79 => 'مبلغ سند برگشتی، از مبلغ تراکنش اصلی بیشتر است.',
            12 => 'درخواست برگشت یک تراکنش رسیده است، در حالی که تراکنش اصلی پیدا نمی شود.',
            14 => 'شماره کارت نامعتبر است.',
            15 => 'چنین صادر کننده کارتی وجود ندارد.',
            33 => 'از تاریخ انقضای کارت گذشته است و کارت دیگر معتبر نیست.',
            38 => 'رمز کارت 3 مرتبه اشتباه وارد شده است در نتیجه کارت غیر فعال خواهد شد.',
            55 => 'خریدار رمز کارت را اشتباه وارد کرده است.',
            61 => 'مبلغ بیش از سقف برداشت می باشد.',
            93 => 'تراکنش Authorize شده است (شماره PIN و PAN درست هستند) ولی امکان سند خوردن وجود ندارد.',
            68 => 'تراکنش در شبکه بانکی Timeout خورده است.',
            34 => 'خریدار یا فیلد CVV2 و یا فیلد ExpDate را اشتباه وارد کرده است (یا اصلا وارد نکرده است).',
            51 => 'موجودی حساب خریدار، کافی نیست.',
            84 => 'سیستم بانک صادر کننده کارت خریدار، در وضعیت عملیاتی نیست.',
            96 => 'کلیه خطاهای دیگر بانکی باعث ایجاد چنین خطایی می گردد.',
        ];

        if (array_key_exists($status, $translations)) {
            throw new PurchaseFailedException($translations[$status]);
        }
        throw new PurchaseFailedException('خطای ناشناخته ای رخ داده است.');
    }

    /**
     * Trigger an exception
     *
     * @param $status
     *
     * @throws InvalidPaymentException
     */
    private function notVerified(int $status): void
    {
        $translations = [
            -1 => 'خطا در پردازش اطلاعات ارسالی (مشکل در یکی از ورودی ها و ناموفق بودن فراخوانی متد برگشت تراکنش)',
            -3 => 'ورودی ها حاوی کارکترهای غیرمجاز میباشند.',
            -4 => 'کلمه عبور یا کد فروشنده اشتباه است (Merchant Authentication Failed)',
            -6 => 'سند قابل برگشت کامل یافته است. یا خارج از زمان 30 دقیقه ارسال شده است.',
            -7 => 'رسید دیجیتالی تهی است.',
            -8 => 'طول ورودی ها بیشتر از حد مجاز است.',
            -9 => 'وجود کارکترهای غیرمجاز در مبلغ برگشتی.',
            -10 => 'رسید دیجیتالی به صورت Base64 نیست (حاوی کاراکترهای غیرمجاز است)',
            -11 => 'طول ورودی ها کمتر از حد مجاز است.',
            -12 => 'مبلغ برگشتی منفی است.',
            -13 => 'مبلغ برگشتی برای برگشت جزئی بیش از مبلغ برگشت نخورده ی رسید دیجیتالی است.',
            -14 => 'چنین تراکنشی تعریف نشده است.',
            -15 => 'مبلغ برگشتی به صورت اعشاری داده شده است.',
            -16 => 'خطای داخلی سیستم',
            -17 => 'برگشت زدن جزیی تراکنش مجاز نمی باشد.',
            -18 => 'IP Address فروشنده نا معتبر است و یا رمز تابع بازگشتی (reverseTransaction) اشتباه است.',
            -100 => 'مبلغ برگشتی با مبلغ فاکتور همخوانی ندارد.',
            -101 => 'اطلاعات پرداخت با فاکتور همخوانی ندارد.',
        ];

        if (array_key_exists($status, $translations)) {
            throw new InvalidPaymentException($translations[$status], (int)$status);
        }
        throw new InvalidPaymentException('خطای ناشناخته ای رخ داده است.', $status);
    }
}
