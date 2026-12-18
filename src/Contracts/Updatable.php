<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * A driver that can change the order of a settled payment.
 */
interface Updatable
{
    /**
     * Send the changed order of the settled payment, as the invoice holds it now, to the gateway.
     *
     * @throws InvalidPaymentException
     */
    public function update(): ReceiptInterface;
}
