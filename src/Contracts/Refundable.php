<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * A driver that can give the money of a payment back: as a whole, and in part where the gateway allows it.
 */
interface Refundable
{
    /**
     * Give the given amount of the payment back to the payer, or its whole amount when none is given.
     *
     * A gateway that can only give the whole amount back refuses any other amount.
     *
     * @param int|float|null $amount in the currency of the invoice; the whole amount when null
     *
     * @throws InvalidPaymentException
     */
    public function refund(int|float|null $amount = null): ReceiptInterface;
}
