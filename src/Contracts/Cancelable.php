<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * A driver that can cancel a payment as a whole.
 */
interface Cancelable
{
    /**
     * Cancel the whole payment at the gateway.
     *
     * @throws InvalidPaymentException
     */
    public function cancel(): ReceiptInterface;
}
