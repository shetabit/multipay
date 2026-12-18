<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * A driver that can give the money of a settled payment back, as a whole or in part.
 */
interface Refundable
{
    /**
     * Give the given amount of the settled payment back to the payer.
     *
     * @param int|float|null $amount in the currency of the invoice; the amount of the invoice when null
     *
     * @throws InvalidPaymentException
     */
    public function refund(int|float|null $amount = null): ReceiptInterface;
}
