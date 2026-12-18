<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Inquiry;

/**
 * A driver that can look up the state of a payment at its gateway.
 */
interface Inquirable
{
    /**
     * Ask the gateway for the state of the payment, without changing it.
     *
     * @throws InvalidPaymentException
     */
    public function inquiry(): Inquiry;
}
