<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * A driver whose gateway has to be told when the goods of a payment are delivered.
 */
interface Deliverable
{
    /**
     * Tell the gateway that the goods of the payment were delivered.
     *
     * @throws InvalidPaymentException
     */
    public function deliver(): ReceiptInterface;
}
