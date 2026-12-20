<?php

namespace Shetabit\Multipay\Drivers\Asanpardakht;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Contracts\Cancelable;
use Shetabit\Multipay\Contracts\Refundable;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\InvalidRefundException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Request;
use Shetabit\Multipay\Traits\HasIranCurrency;

class Asanpardakht extends Driver implements Cancelable, Refundable
{
    use HasIranCurrency;
    const TokenURL = 'Token';
    const TimeURL = 'Time';
    const TranResultURL = 'TranResult';
    const CardHashURL = 'CardHash';
    const SettlementURL = 'Settlement';
    const VerifyURL = 'Verify';
    const CancelURL = 'Cancel';
    const ReverseURL = 'Reverse';

    /**
     * Asanpardakht constructor.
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
     */
    public function purchase(): string|int|null
    {
        $result = $this->token();

        if (!isset($result['status_code']) || $result['status_code'] != 200) {
            $this->purchaseFailed($result['status_code']);
        }

        $this->invoice->transactionId($result['content']);

        // return the transaction's id
        return $this->invoice->getTransactionId();
    }

    /**
     * Pay the Invoice
     */
    public function pay(): RedirectionForm
    {
        $data = [
            'RefID' => $this->invoice->getTransactionId()
        ];

        //set mobileap for get user cards
        if (!empty($this->invoice->getDetails()['mobile'])) {
            $data['mobileap'] = $this->invoice->getDetails()['mobile'];
        }

        return $this->redirectWithForm($this->settings->apiPaymentUrl, $data, 'POST');
    }

    /**
     * Verify payment
     *
     *
     * @throws InvalidPaymentException
     */
    public function verify(): ReceiptInterface
    {
        $result = $this->transactionResult();

        if (!isset($result['status_code']) || $result['status_code'] != 200) {
            $this->verifyFailed($result['status_code']);
        }

        // the invoice number of the callback must belong to the transaction that is being verified
        if ((string) $this->localInvoiceId() !== (string) $this->invoice->getTransactionId()
            && (string) ($result['content']['refID'] ?? '') !== (string) $this->invoice->getTransactionId()
        ) {
            throw new InvalidPaymentException('the transaction of the callback does not belong to this payment');
        }

        // the requests about the verified payment read its pay gate transaction id from the invoice
        $this->invoice->referenceId($result['content']['payGateTranID']);

        //step1: verify
        $verify_result = $this->verifyTransaction();

        if (!isset($verify_result['status_code']) || $verify_result['status_code'] != 200) {
            $this->verifyFailed($verify_result['status_code']);
        }

        //step2: settlement
        $this->settlement();

        $receipt = $this->createReceipt($result['content']['payGateTranID']);
        $receipt->detail([
            'traceNo' => $result['content']['payGateTranID'],
            'referenceNo' => $result['content']['rrn'],
            'transactionId' => $result['content']['refID'],
            'cardNo' => $result['content']['cardNumber'],
        ]);

        return $receipt;
    }

    /**
     * send request to Asanpardakht
     *
     * @param $method
     * @param $url
     */
    protected function callApi(string $method, string $url, array $data = []): array
    {
        $client = new Client(['base_uri' => $this->settings->apiRestPaymentUrl]);

        $response = $client->request($method, $url, [
            'json' => $data,
            'headers' => [
                'Content-Type' => 'application/json',
                'usr' => $this->settings->username,
                'pwd' => $this->settings->password
            ],
            'http_errors' => false,
        ]);

        return [
            'status_code' => $response->getStatusCode(),
            'content' => json_decode($response->getBody()->getContents(), true)
        ];
    }

    /**
     * Generate the payment's receipt
     *
     * @param $referenceId
     */
    protected function createReceipt(string|int $referenceId): Receipt
    {
        return new Receipt('asanpardakht', $referenceId);
    }

    /**
     * call create token request
     */
    protected function token(): array
    {
        $localInvoiceId = $this->numericUuid();
        $query = (str_contains($this->settings->callbackUrl, '?') ? '&' : '?')
            . http_build_query(['invoice' => $localInvoiceId]);

        return $this->callApi('POST', self::TokenURL, [
            'serviceTypeId' => 1,
            'merchantConfigurationId' => $this->settings->merchantConfigID,
            'localInvoiceId' => $localInvoiceId,
            'amountInRials' => $this->convertAmountToRial($this->invoice->getAmount()),
            'localDate' => $this->getTime()['content'],
            'callbackURL' => $this->settings->callbackUrl . $query,
            'paymentId' => '0',
            'additionalData' => '',
        ]);
    }

    /**
     * Give the whole payment back, with a reverse of the gateway.
     *
     * @throws InvalidRefundException
     */
    public function refund(int|float|null $amount = null): ReceiptInterface
    {
        $this->requireWholeRefund($amount);

        return $this->operate(self::ReverseURL, InvalidRefundException::class);
    }

    /**
     * Asanpardakht only reverses a payment as a whole.
     */
    public static function supportsPartialRefunds(): bool
    {
        return false;
    }

    /**
     * @throws InvalidPaymentException
     */
    public function cancel(): ReceiptInterface
    {
        return $this->operate(self::CancelURL);
    }

    /**
     * Ask the gateway for an operation on the verified payment.
     *
     * @param class-string<InvalidPaymentException> $exception thrown when the operation fails
     *
     * @throws InvalidPaymentException
     */
    protected function operate(string $url, string $exception = InvalidPaymentException::class): Receipt
    {
        $payGateTransactionId = $this->requireReferenceId($exception);

        try {
            $result = $this->callApi('POST', $url, [
                'merchantConfigurationId' => (int)$this->settings->merchantConfigID,
                'payGateTranId' => (int)$payGateTransactionId,
            ]);
        } catch (GuzzleException $guzzleException) {
            throw new $exception('ارتباط با درگاه پرداخت برقرار نشد.', 0, $guzzleException);
        }

        if ($result['status_code'] != 200) {
            throw new $exception($this->translateStatus($result['status_code']), $result['status_code']);
        }

        return $this->createReceipt($payGateTransactionId)
            ->detail(is_array($result['content']) ? $result['content'] : []);
    }
    /**
     * send verify request
     */
    protected function verifyTransaction(): array
    {
        return $this->callApi('POST', self::VerifyURL, [
            'merchantConfigurationId' => (int)$this->settings->merchantConfigID,
            'payGateTranId' => (int)$this->requireReferenceId()
        ]);
    }

    /**
     * send settlement request
     */
    protected function settlement(): array
    {
        return $this->callApi('POST', self::SettlementURL, [
            'merchantConfigurationId' => (int)$this->settings->merchantConfigID,
            'payGateTranId' => (int)$this->requireReferenceId()
        ]);
    }

    /**
     * get card hash request
     */
    protected function cardHash(): array
    {
        return $this->callApi('GET', self::CardHashURL . '?merchantConfigurationId=' . $this->settings->merchantConfigID . '&localInvoiceId=' . $this->localInvoiceId(), []);
    }

    /**
     * get transaction result
     */
    protected function transactionResult(): array
    {
        return $this->callApi('GET', self::TranResultURL . '?merchantConfigurationId=' . $this->settings->merchantConfigID . '&localInvoiceId=' . $this->localInvoiceId(), []);
    }

    /**
     * The local invoice id of the payment, which identifies it in the TranResult and CardHash requests.
     *
     * The purchase sends a number as `localInvoiceId` and appends it to the callback url as `invoice`,
     * but returns the RefID of the gateway as the transaction id. Looking the transaction up with that
     * RefID fails with "400 bad request", so the number of the callback is used whenever there is one.
     */
    protected function localInvoiceId(): string|int|null
    {
        $invoice = Request::input('invoice');

        if (is_scalar($invoice) && ctype_digit((string) $invoice)) {
            return (string) $invoice;
        }

        return $this->invoice->getTransactionId();
    }

    /**
     * get Asanpardakht server time
     */
    protected function getTime(): array
    {
        return $this->callApi('GET', self::TimeURL);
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
     * Fail the verification with the translated status of the gateway.
     *
     * @throws InvalidPaymentException
     */
    protected function verifyFailed(int|string|null $status) : never
    {
        throw new InvalidPaymentException($this->translateStatus($status), (int) $status);
    }

    /**
     * The message of the given status code of the gateway.
     */
    protected function translateStatus(int|string|null $status) : string
    {
        $translations = [
            400 => 'bad request',
            401 => 'unauthorized. probably wrong or unsent header(s)',
            471 => 'identity not trusted to proceed',
            472 => 'no records found',
            473 => 'invalid merchant username or password',
            474 => 'invalid incoming request machine ip. check response body to see your actual public IP address',
            475 => 'invoice identifier is not a number',
            476 => 'request amount is not a number',
            477 => 'request local date length is invalid',
            478 => 'request local date is not in valid format',
            479 => 'invalid service type id',
            480 => 'invalid payer id',
            481 => 'incorrect settlement description format',
            482 => 'settlement slices does not match total amount',
            483 => 'unregistered iban',
            484 => 'internal error for other reasons',
            485 => 'invalid local date',
            486 => 'amount not in range',
            487 => 'service not found or not available for merchant',
            488 => 'invalid default callback',
            489 => 'duplicate local invoice id',
            490 => 'merchant disabled or misconfigured',
            491 => 'too many settlement destinations',
            492 => 'unprocessable request',
            493 => 'error processing special request for other reasons like business restrictions',
            494 => 'invalid payment_id for governmental payment',
            495 => 'invalid referenceId in additionalData',
            496 => 'invalid json in additionalData',
            497 => 'invalid payment_id location',
            571 => 'misconfiguration OR not yet processed',
            572 => 'misconfiguration OR transaction status undetermined',
            573 => 'misconfiguraed valid ips for configuration OR unable to request for verification due to an internal error',
            574 => 'internal error in uthorization',
            575 => 'no valid ibans found for merchant',
            576 => 'internal error',
            577 => 'internal error',
            578 => 'no default sharing is defined for merchant',
            579 => 'cant submit ibans with default sharing endpoint',
            580 => 'error processing special request'
        ];

        return $translations[(int) $status] ?? 'خطای ناشناخته ای رخ داده است.';
    }
}
