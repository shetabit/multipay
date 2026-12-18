<?php

namespace Shetabit\Multipay\Tests\Drivers;

use Shetabit\Multipay\Abstracts\Driver;
use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Contracts\Cancelable;
use Shetabit\Multipay\Contracts\Deliverable;
use Shetabit\Multipay\Contracts\EligibilityCheckable;
use Shetabit\Multipay\Contracts\Inquirable;
use Shetabit\Multipay\Contracts\ReceiptInterface;
use Shetabit\Multipay\Contracts\Refundable;
use Shetabit\Multipay\Contracts\Reversible;
use Shetabit\Multipay\Contracts\Settleable;
use Shetabit\Multipay\Contracts\Updatable;
use Shetabit\Multipay\Eligibility;
use Shetabit\Multipay\Inquiry;
use Shetabit\Multipay\Invoice;
use Shetabit\Multipay\Receipt;
use Shetabit\Multipay\RedirectionForm;

/**
 * A driver that offers every optional feature. Each feature answers with the
 * ids it was given and the instance that did the work.
 */
class FeatureDriver extends Driver implements
    Inquirable,
    EligibilityCheckable,
    Settleable,
    Reversible,
    Cancelable,
    Refundable,
    Deliverable,
    Updatable
{
    public const DRIVER_NAME = 'feature';
    public const TRANSACTION_ID = 'feature-transaction';
    public const REFERENCE_ID = 'feature-reference';

    public function __construct(Invoice $invoice, array|object $settings)
    {
        $this->invoice($invoice);
        $this->settings = (object) $settings;
    }

    public function purchase() : string|int|null
    {
        $this->invoice->transactionId(static::TRANSACTION_ID);

        return static::TRANSACTION_ID;
    }

    public function pay() : RedirectionForm
    {
        return $this->redirectWithForm('/', [], 'GET');
    }

    public function verify() : ReceiptInterface
    {
        return new Receipt(static::DRIVER_NAME, static::REFERENCE_ID);
    }

    public function inquiry() : Inquiry
    {
        return new Inquiry(static::DRIVER_NAME, PaymentStatus::VERIFIED)->detail($this->answer('inquiry'));
    }

    public function checkEligibility() : Eligibility
    {
        return new Eligibility(static::DRIVER_NAME, true)->detail($this->answer('checkEligibility'));
    }

    public function settle() : ReceiptInterface
    {
        return $this->receipt('settle');
    }

    public function reverse() : ReceiptInterface
    {
        return $this->receipt('reverse');
    }

    public function cancel() : ReceiptInterface
    {
        return $this->receipt('cancel');
    }

    public function refund(int|float|null $amount = null) : ReceiptInterface
    {
        return $this->receipt('refund')->detail('amount', $amount);
    }

    public function deliver() : ReceiptInterface
    {
        return $this->receipt('deliver');
    }

    public function update() : ReceiptInterface
    {
        return $this->receipt('update');
    }

    private function receipt(string $feature) : Receipt
    {
        return new Receipt(static::DRIVER_NAME, $feature)->detail($this->answer($feature));
    }

    private function answer(string $feature) : array
    {
        return [
            'feature' => $feature,
            'instance' => spl_object_id($this),
            'transactionId' => $this->invoice->getTransactionId(),
            'referenceId' => $this->invoice->getReferenceId(),
        ];
    }
}
