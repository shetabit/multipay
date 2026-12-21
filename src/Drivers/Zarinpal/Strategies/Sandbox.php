<?php

namespace Shetabit\Multipay\Drivers\Zarinpal\Strategies;

use Shetabit\Multipay\Drivers\Zarinpal\Zarinpal;

class Sandbox extends Normal
{
    /**
     * Build the purchase request payload for the sandbox API.
     */
    protected function purchasePayload(int|float $amount, string $description): array
    {
        return [
            'merchant_id' => $this->settings->merchantId,
            'amount' => $amount,
            'currency' => 'IRR',
            'callback_url' => $this->settings->callbackUrl,
            'description' => $description,
            'AdditionalData' => $this->invoice->getDetails(),
        ];
    }

    /**
     * Retrieve purchase url.
     */
    protected function getPurchaseUrl(): string
    {
        return Zarinpal::buildUrl($this->settings->sandboxBaseUrl, Zarinpal::PURCHASE_URL);
    }

    /**
     * Retrieve payment url.
     */
    protected function getPaymentUrl(): string
    {
        return Zarinpal::buildUrl($this->settings->sandboxBaseUrl, Zarinpal::PAYMENT_URL);
    }

    /**
     * Retrieve verification url.
     */
    protected function getVerificationUrl(): string
    {
        return Zarinpal::buildUrl($this->settings->sandboxBaseUrl, Zarinpal::VERIFICATION_URL);
    }
}
