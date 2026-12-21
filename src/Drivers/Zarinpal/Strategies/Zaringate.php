<?php

namespace Shetabit\Multipay\Drivers\Zarinpal\Strategies;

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
use SoapClient;

class Zaringate extends Driver
{
    use HasIranCurrency;
    use InteractsWithZarinpal;

    /**
     * Construct the strategy with the relevant settings.
     */
    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object) $settings;
    }

    /**
     * Purchase Invoice.
     *
     * @throws PurchaseFailedException
     * @throws \SoapFault
     */
    public function purchase(): string|int|null
    {
        $details = $this->invoice->getDetails();
        $data = [
            'MerchantID' => $this->settings->merchantId,
            'Amount' => $this->convertAmountToRial($this->invoice->getAmount()),
            'CallbackURL' => $this->settings->callbackUrl,
            'Description' => !empty($details['description']) ? $details['description'] : $this->settings->description,
            'Mobile' => $details['mobile'] ?? '',
            'Email' => $details['email'] ?? '',
            'AdditionalData' => $details,
        ];

        $client = new SoapClient($this->getPurchaseUrl(), ['encoding' => 'UTF-8']);
        $result = $client->PaymentRequest($data);

        $status = $result->Status;
        if ($status != 100 || empty($result->Authority)) {
            throw new PurchaseFailedException(
                $this->translateStatus($status, self::UNKNOWN_PAYMENT_ERROR),
                $status
            );
        }

        $this->invoice->transactionId($result->Authority);

        return $this->invoice->getTransactionId();
    }

    /**
     * Pay the Invoice.
     */
    public function pay(): RedirectionForm
    {
        $payUrl = str_replace(':authority', $this->invoice->getTransactionId(), $this->getPaymentUrl());

        return $this->redirectWithForm($payUrl, [], 'GET');
    }

    /**
     * Verify payment.
     *
     * @throws InvalidPaymentException
     * @throws \SoapFault
     */
    public function verify(): ReceiptInterface
    {
        $authority = $this->invoice->getTransactionId() ?? $this->getRequest()->input('Authority');
        $client = new SoapClient($this->getVerificationUrl(), ['encoding' => 'UTF-8']);
        $result = $client->PaymentVerification([
            'MerchantID' => $this->settings->merchantId,
            'Authority' => $authority,
            'Amount' => $this->convertAmountToToman($this->invoice->getAmount()),
        ]);

        $status = $result->Status;
        if ($status != 100) {
            throw new InvalidPaymentException(
                $this->translateStatus($status, self::UNKNOWN_PAYMENT_ERROR),
                $status
            );
        }

        return $this->createReceipt($result->RefID);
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
        return $this->buildUrl($this->settings->zaringateBaseUrl, Zarinpal::ZARINGATE_WSDL_URL);
    }

    /**
     * Retrieve payment url.
     */
    protected function getPaymentUrl(): string
    {
        return $this->buildUrl($this->settings->normalBaseUrl, Zarinpal::ZARINGATE_PAYMENT_URL);
    }

    /**
     * Retrieve verification url.
     */
    protected function getVerificationUrl(): string
    {
        return $this->buildUrl($this->settings->zaringateBaseUrl, Zarinpal::ZARINGATE_WSDL_URL);
    }
}
