<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Exceptions\InvalidRefundException;

/**
 * A driver that can give the money of a payment back: as a whole, and in part where the gateway allows it.
 */
interface Refundable
{
    /**
     * Give the given amount of the payment back to the payer, or its whole amount when none is given.
     *
     * A driver that does not support partial refunds refuses any other amount than the whole one.
     *
     * @param int|float|null $amount in the currency of the invoice; the whole amount when null
     *
     * @throws InvalidRefundException
     */
    public function refund(int|float|null $amount = null): ReceiptInterface;

    /**
     * Whether refund() can give a part of the payment back, and not only its whole amount.
     *
     * Static, so that it can be asked without creating the driver.
     */
    public static function supportsPartialRefunds(): bool;
}
