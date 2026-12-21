<?php

namespace Shetabit\Multipay\Drivers\Zarinpal\Strategies;

use GuzzleHttp\Client;
use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Drivers\Zarinpal\InteractsWithZarinpal;
use Shetabit\Multipay\Drivers\Zarinpal\Zarinpal;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PurchaseFailedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;
use Shetabit\Multipay\Traits\HasIranCurrency;

class Normal extends Driver
{
    use HasIranCurrency;
    use InteractsWithZarinpal;

    /**
     * HTTP Client.
     */
    protected Client $client;

    /**
     * Construct the strategy with the relevant settings.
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
     * @throws PurchaseFailedException
     */
    public function purchase(): string|int|null
    {
        $amount = $this->convertAmountToRial($this->invoice->getAmount());
        $details = $this->invoice->getDetails();
        $description = !empty($details['description']) ? $details['description'] : $this->settings->description;

        $result = $this->post($this->getPurchaseUrl(), $this->purchasePayload($amount, $description));

        if (!empty($result['errors']) || ($result['data']['code'] ?? null) != 100) {
            $code = $result['errors']['code'] ?? $result['data']['code'] ?? 0;
            throw new PurchaseFailedException(
                $this->translateStatus($code, self::UNKNOWN_PAYMENT_ERROR),
                $code
            );
        }

        $this->invoice->transactionId($result['data']['authority']);

        return $this->invoice->getTransactionId();
    }

    /**
     * Pay the Invoice.
     */
    public function pay(): RedirectionForm
    {
        $payUrl = $this->getPaymentUrl() . $this->invoice->getTransactionId();

        return $this->redirectWithForm($payUrl, [], 'GET');
    }

    /**
     * Verify payment.
     *
     * @throws InvalidPaymentException
     */
    public function verify(): ReceiptInterface
    {
        $authority = $this->invoice->getTransactionId() ?? $this->getRequest()->input('Authority');
        $result = $this->post($this->getVerificationUrl(), [
            'merchant_id' => $this->settings->merchantId,
            'authority' => $authority,
            'amount' => $this->convertAmountToRial($this->invoice->getAmount()),
        ]);

        $data = $result['data'] ?? [];
        $code = $data['code'] ?? null;

        if (empty($data) || !isset($data['ref_id']) || ($code != 100 && $code != 101)) {
            $errorCode = $result['errors']['code'] ?? $code ?? 0;
            throw new InvalidPaymentException(
                $this->translateStatus($errorCode, self::UNKNOWN_PAYMENT_ERROR),
                $errorCode
            );
        }

        $refId = $data['ref_id'];

        return $this->createReceipt($refId)->detail([
            'code' => $code,
            'message' => $data['message'] ?? null,
            'card_hash' => $data['card_hash'] ?? null,
            'card_pan' => $data['card_pan'] ?? null,
            'ref_id' => $refId,
            'fee_type' => $data['fee_type'] ?? null,
            'fee' => $data['fee'] ?? null,
            'order_id' => $data['order_id'] ?? null,
        ]);
    }

    /**
     * Build the purchase request payload.
     */
    protected function purchasePayload(int|float $amount, string $description): array
    {
        $data = [
            'merchant_id' => $this->settings->merchantId,
            'amount' => $amount,
            'currency' => 'IRR',
            'callback_url' => $this->settings->callbackUrl,
            'description' => $description,
            'metadata' => $this->invoice->getDetails(),
        ];

        if (isset($this->settings->wages)) {
            $data['wages'] = $this->settings->wages;
        }

        return $data;
    }

    /**
     * Send a JSON POST request and decode the response body.
     */
    protected function post(string $url, array $data): array
    {
        $response = $this->client->request('POST', $url, [
            'json' => $data,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'http_errors' => false,
        ]);

        return json_decode($response->getBody()->getContents(), true) ?? [];
    }

    /**
     * Generate the payment's receipt.
     */
    protected function createReceipt(string|int $referenceId): Receipt
    {
        return new Receipt('zarinpal', $referenceId);
    }

    /**
     * Retrieve purchase url.
     */
    protected function getPurchaseUrl(): string
    {
        return $this->buildUrl($this->settings->normalBaseUrl, Zarinpal::PURCHASE_URL);
    }

    /**
     * Retrieve payment url.
     */
    protected function getPaymentUrl(): string
    {
        return $this->buildUrl($this->settings->normalBaseUrl, Zarinpal::PAYMENT_URL);
    }

    /**
     * Retrieve verification url.
     */
    protected function getVerificationUrl(): string
    {
        return $this->buildUrl($this->settings->normalBaseUrl, Zarinpal::VERIFICATION_URL);
    }
}
