<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * A driver that can reverse a verified payment, which most gateways allow until they settle it.
 */
interface Reversible
{
    /**
     * Reverse the verified payment, which gives its whole amount back to the payer.
     *
     * @throws InvalidPaymentException
     */
    public function reverse(): ReceiptInterface;
}
