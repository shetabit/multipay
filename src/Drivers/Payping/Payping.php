<?php

namespace Shetabit\Multipay\Drivers\Payping;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PreviouslyVerifiedException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Exceptions\TimeoutException;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;

class Payping extends Driver
{
    use HasIranCurrency;

    public const string PURCHASE_URL = '/v3/pay/';
    public const string PAYMENT_URL = '/v3/pay/start/';
    public const string VERIFICATION_URL = '/v3/pay/verify/';

    /**
     * Payping Client.
     */
    protected Client $client;

    /**
     * Payping constructor.
     * Construct the class with the relevant settings.
     *
     * @param $settings
     * @throws InvalidPaymentException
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
     * Retrieve a value from the gateway's response, no matter how it is cased.
     */
    private function extractResponseValue(mixed $body, string $name) : mixed
    {
        if (!is_array($body)) {
            return null;
        }

        $key = array_find(
            array_keys($body),
            static fn ($key): bool => strcasecmp((string) $key, $name) === 0
        );

        return $key === null ? null : $body[$key];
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
        $name = $this->extractDetails('name');
        $mobile = $this->extractDetails('mobile');
        $email = $this->extractDetails('email');
        $description = $this->extractDetails('description');

        $data = [
            'amount' => $this->convertAmountToToman($this->invoice->getAmount()),
            'returnUrl' => $this->settings->callbackUrl,
            'payerIdentity' => $mobile ?: $email,
            'payerName' => $name,
            'description' => $description,
            'clientRefId' => $this->invoice->getUuid(),
        ];

        try {
            $response = $this->client->request(
                'POST',
                $this->buildUrl(self::PURCHASE_URL),
                [
                    'json' => $data,
                    'headers' => [
                        'Accept' => 'application/json',
                        'Authorization' => 'bearer '.$this->settings->merchantId,
                    ],
                    'http_errors' => false,
                ]
            );
        } catch (GuzzleException $exception) {
            throw new PurchaseFailedException('ارتباط با درگاه پرداخت برقرار نشد.', 0, $exception);
        }

        $body = @json_decode($response->getBody()->getContents(), true);
        $statusCode = $response->getStatusCode();

        if ($statusCode !== 200) {
            throw new PurchaseFailedException(
                $this->errorMessage($body, $statusCode),
                $this->errorCode($body) ?? $statusCode
            );
        }

        $paymentCode = $this->extractResponseValue($body, 'paymentCode');

        if (empty($paymentCode)) {
            throw new PurchaseFailedException($this->convertStatusCodeToMessage($statusCode));
        }

        $this->invoice->transactionId($paymentCode);


        // return the transaction's id
        return $this->invoice->getTransactionId();
    }

    /**
     * Pay the Invoice
     */
    public function pay() : RedirectionForm
    {
        $payUrl = $this->buildUrl(self::PAYMENT_URL) . $this->invoice->getTransactionId();

        return $this->redirectWithForm($payUrl, [], 'GET');
    }

    /**
     * Verify payment
     *
     * @throws InvalidPaymentException
     * @throws PreviouslyVerifiedException
     * @throws TimeoutException when the gateway is still verifying the payment
     */
    public function verify() : ReceiptInterface
    {
        $refId = $this->callbackReferenceId();

        if (empty($refId)) {
            $this->notVerified('پارامترهای بازگشتی از درگاه معتبر نیست', 400);
        }

        $paymentCode = $this->invoice->getTransactionId();

        if ($paymentCode === null || $paymentCode === '') {
            throw new InvalidPaymentException('The transaction id of the payment is missing.');
        }

        $data = [
            'paymentRefId' => $refId,
            'paymentCode' => $paymentCode,
            'amount' => $this->convertAmountToToman($this->invoice->getAmount()),
        ];

        try {
            $response = $this->client->request(
                'POST',
                $this->buildUrl(self::VERIFICATION_URL),
                [
                    'json' => $data,
                    'headers' => [
                        'Accept' => 'application/json',
                        'Authorization' => 'bearer '.$this->settings->merchantId,
                    ],
                    'http_errors' => false,
                ]
            );
        } catch (GuzzleException $exception) {
            throw new InvalidPaymentException('ارتباط با درگاه پرداخت برقرار نشد.', 0, $exception);
        }

        $body = @json_decode($response->getBody()->getContents(), true);

        $statusCode = $response->getStatusCode();

        // the gateway is still verifying the payment, and asks to verify it again
        if ($statusCode === 202 || $statusCode === 502) {
            throw new TimeoutException('عملیات تایید تراکنش در حال پردازش است. لطفا مجددا تلاش نمایید.', $statusCode);
        }

        if ($statusCode !== 200) {
            $code = $this->errorCode($body);

            if ($statusCode === 409 && $code === 110) {
                throw new PreviouslyVerifiedException('تراکنش قبلاً وریفای شده است', $code);
            }

            $this->notVerified($this->errorMessage($body, $statusCode), $code ?? $statusCode);
        }

        $receipt = $this->createReceipt($refId);

        $receipt->detail([
            'cardNumber' => $this->extractResponseValue($body, 'cardNumber'),
        ]);

        return $receipt;
    }

    /**
     * The reference id of the payment: `paymentRefId` of the callback's `data`, or `refid` of older callbacks.
     */
    private function callbackReferenceId() : string|int|null
    {
        $data = $this->getRequest()->input('data');
        $callback = is_string($data) ? json_decode($data, true) : null;
        $refId = is_array($callback)
            ? $this->extractResponseValue($callback, 'paymentRefId')
            : $this->getRequest()->input('refid');

        return is_string($refId) || is_int($refId) ? $refId : null;
    }

    /**
     * Combine the configured base url with a relative endpoint path.
     */
    protected function buildUrl(string $path): string
    {
        return rtrim($this->settings->normalBaseUrl, '/') . $path;
    }

    /**
     * Generate the payment's receipt
     *
     * @param $referenceId
     */
    protected function createReceipt(string|int $referenceId): Receipt
    {
        return new Receipt('payping', $referenceId);
    }

    /**
     * Trigger an exception
     *
     * @param $message
     *
     * @throws InvalidPaymentException
     */
    private function notVerified(string|null $message, int $status): never
    {
        throw new InvalidPaymentException($message, $status);
    }

    /**
     * Retrieve related message to given status code
     *
     * @param $statusCode
     */
    private function convertStatusCodeToMessage(int $statusCode) : string
    {
        $messages = [
            400 => 'مشکلی در ارسال درخواست وجود دارد',
            401 => 'عدم دسترسی',
            403 => 'دسترسی غیر مجاز',
            404 => 'آیتم درخواستی مورد نظر موجود نمی باشد',
            500 => 'مشکلی در سرور درگاه پرداخت رخ داده است',
            503 => 'سرور درگاه پرداخت در حال حاضر قادر به پاسخگویی نمی باشد',
        ];

        $unknown = 'خطای ناشناخته ای در درگاه پرداخت رخ داده است';

        return $messages[$statusCode] ?? $unknown;
    }

    /**
     * The error code of the gateway (`metaData.code`) in an error answer.
     */
    private function errorCode(mixed $body) : int|null
    {
        $code = $this->extractResponseValue($this->extractResponseValue($body, 'metaData'), 'code');

        return is_numeric($code) ? (int) $code : null;
    }

    /**
     * The messages of an error answer of the gateway, or the message of its status code.
     */
    private function errorMessage(mixed $body, int $statusCode) : string
    {
        $errors = $this->extractResponseValue($this->extractResponseValue($body, 'metaData'), 'errors');
        $messages = [];

        foreach (is_array($errors) ? $errors : [] as $error) {
            $message = $this->extractResponseValue($error, 'message');

            if (is_string($message) && trim($message) !== '') {
                $messages[] = trim($message);
            }
        }

        $detail = $this->extractResponseValue($body, 'detail');

        if ($messages === [] && is_string($detail) && trim($detail) !== '') {
            $messages[] = trim($detail);
        }

        return $messages === [] ? $this->convertStatusCodeToMessage($statusCode) : implode(' | ', $messages);
    }
}
