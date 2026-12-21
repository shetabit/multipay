<?php

namespace Shetabit\Multipay\Drivers\SEP;

use GuzzleHttp\Client;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;

class SEP extends Driver
{
    use HasIranCurrency;

    public const string TOKEN_URL = '/onlinepg/onlinepg';
    public const string PAYMENT_URL = '/OnlinePG/OnlinePG';
    public const string VERIFICATION_URL = '/verifyTxnRandomSessionkey/ipg/VerifyTransaction';

    /**
     * SEP HTTP Client.
     */
    protected Client $client;

    /**
     * The payment page the token response names in its X-IPG-Url header, if any.
     *
     * SEP sends it for terminals on its neo-pg gateway, which expect the token there instead of at apiPaymentUrl.
     */
    protected string|null $paymentUrl = null;

    /**
     * SEP constructor.
     * Construct the class with the relevant settings.
     *
     * @param $settings
     */
    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object)$settings;
        $this->client = new Client([
            'curl' => [CURLOPT_SSL_CIPHER_LIST => 'DEFAULT@SECLEVEL=1'],
        ]);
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
            'action' => 'token',
            'TerminalId' => $this->settings->terminalId,
            'Amount' => $this->convertAmountToRial($this->invoice->getAmount()),
            'ResNum' => $this->invoice->getUuid(),
            'RedirectUrl' => $this->settings->callbackUrl,
            'CellNumber' => $this->invoice->getDetail('mobile') ?? '',
            'ResNum1' => $this->invoice->getDetail('ResNum1') ?? '',
            'ResNum2' => $this->invoice->getDetail('ResNum2') ?? '',
            'ResNum3' => $this->invoice->getDetail('ResNum3') ?? '',
            'ResNum4' => $this->invoice->getDetail('ResNum4') ?? '',
        ];

        $response = $this->client->post(
            $this->buildUrl(self::TOKEN_URL),
            [
                'json' => $data,
            ]
        );

        $responseStatus = $response->getStatusCode();

        if ($responseStatus !== 200) { // if something has done in a wrong way
            $this->purchaseFailed(0);
        }

        $jsonBody = $response->getBody()->getContents();
        $responseData = json_decode($jsonBody, true);

        if ($responseData['status'] != 1) {
            $this->purchaseFailed($responseData['errorCode']);
        }

        // set transaction id
        $this->invoice->transactionId($responseData['token']);
        $this->paymentUrl = $this->httpsUrl($response->getHeaderLine('X-IPG-Url'));

        // return the transaction's id
        return $this->invoice->getTransactionId();
    }

    /**
     * Pay the Invoice
     */
    public function pay(): RedirectionForm
    {
        $payUrl = $this->paymentUrl ?? $this->buildUrl(self::PAYMENT_URL);

        return $this->redirectWithForm(
            $payUrl,
            [
                'Token' => $this->invoice->getTransactionId(),
                'GetMethod' => false,
            ]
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
        $status = (int)$this->getRequest()->input('Status');
        if ($status !== 2) {
            throw new InvalidPaymentException($this->translateStatus($status), $status);
        }

        $data = [
            'RefNum' => $this->getRequest()->input('RefNum'),
            'TerminalNumber' => $this->settings->terminalId,
        ];

        if ($this->invoice->getTransactionId() !== $this->getRequest()->input('Token')) {
            $this->notVerified(-108);
        }

        $response = $this->client->post(
            $this->buildUrl(self::VERIFICATION_URL),
            [
                'json' => $data,
            ]
        );

        if ($response->getStatusCode() !== 200) {
            $this->notVerified(0);
        }

        $jsonData = $response->getBody()->getContents();
        $responseData = json_decode($jsonData, true);

        if ($responseData['ResultCode'] != 0) {
            $this->notVerified($responseData['ResultCode']);
        }

        $transactionDetail = $responseData['TransactionDetail'];

        $verifiedAmount = $this->convertAmountToRial($this->invoice->getAmount());
        if ($verifiedAmount !== $transactionDetail['AffectiveAmount']) {
            $this->notVerified(-107);
        }

        $receipt = $this->createReceipt($data['RefNum']);
        $receipt->detail([
            'traceNo' => $transactionDetail['StraceNo'],
            'referenceNo' => $transactionDetail['RRN'],
            'transactionId' => $this->getRequest()->input('ResNum'),
            'RefNum' => $transactionDetail['RefNum'],
            'cardNo' => $transactionDetail['MaskedPan'],
        ]);

        // Add additional data specific for SEP gateway
        $receipt->detail([
            'TerminalNumber' => $transactionDetail['TerminalNumber'],
            'OrginalAmount' => $transactionDetail['OrginalAmount'],
            'AffectiveAmount' => $transactionDetail['AffectiveAmount'],
            'StraceDate' => $transactionDetail['StraceDate'],
            // SEP documents are not up-to-date. This will fix different
            // between variable name in docs and actual returned values.
            'Amount' => $transactionDetail['OrginalAmount'],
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
     * The given url if it is a valid https url, null otherwise.
     */
    private function httpsUrl(string $url): string|null
    {
        $isHttps = strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https';

        return $isHttps && filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : null;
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
        throw new PurchaseFailedException($this->translateStatus($status), (int) $status);
    }

    /**
     * The message of the error code of the token request, or of the status of the callback.
     */
    protected function translateStatus(int|string|null $status) : string
    {
        $translations = [
            1 => ' تراکنش توسط خریدار لغو شده است.',
            2 => 'پرداخت با موفقیت انجام شد.',
            3 => 'پرداخت انجام نشد.',
            4 => 'کاربر در بازه زمانی تعیین شده پاسخی ارسال نکرده است.',
            5 => 'پارامترهای ارسالی نامعتبر است.',
            8 => 'آدرس سرور پذیرنده نامعتبر است.',
            9 => 'رمز کارت 3 مرتبه اشتباه وارد شده است در نتیجه کارت غیر فعال خواهد شد.',
            10 => 'توکن ارسال شده یافت نشد.',
            11 => 'با این شماره ترمینال فقط تراکنش های توکنی قابل پرداخت هستند.',
            12 => 'شماره ترمینال ارسال شده یافت نشد.',
            21 => 'محدودیت های مدل چند حسابی رعایت نشده است.',
        ];

        return $translations[(int) $status] ?? 'خطای ناشناخته ای رخ داده است.';
    }

    /**
     * Trigger an exception
     *
     * @param $status
     *
     * @throws InvalidPaymentException
     */
    private function notVerified(int|string|null $status): void
    {
        $translations = [
            -2 => ' تراکنش یافت نشد.',
            -6 => 'بیش از 30 دقیقه از زمان اجرای تراکنش گذشته است.',
            2 => 'درخواست تکراری می باشد.',
            5 => 'تراکنش برگشت خورده می باشد.',
            -104 => 'ترمینال ارسالی غیرفعال می باشد.',
            -105 => 'ترمینال ارسالی در سیستم موجود نمی باشد.',
            -106 => 'آدرس آی پی درخواستی غیر مجاز می باشد.',
            -107 => 'مبلغ برگشتی با مبلغ فاکتور همخوانی ندارد.',
            -108 => 'اطلاعات پرداخت با فاکتور همخوانی ندارد.',
        ];

        if (array_key_exists($status, $translations)) {
            throw new InvalidPaymentException($translations[$status], (int)$status);
        }
        throw new InvalidPaymentException('خطای ناشناخته ای رخ داده است.', (int)$status);
    }
}
