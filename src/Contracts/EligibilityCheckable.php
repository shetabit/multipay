<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Eligibility;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * A driver that can tell, before the purchase, whether its gateway accepts an invoice.
 */
interface EligibilityCheckable
{
    /**
     * Ask the gateway whether the amount of the invoice can be paid with it.
     *
     * @throws InvalidPaymentException
     */
    public function checkEligibility(): Eligibility;
}
