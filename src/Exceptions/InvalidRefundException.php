<?php

namespace Shetabit\Multipay\Exceptions;

/**
 * A refund that failed: the gateway refused it or could not be reached, or the invoice lacks what it needs.
 */
class InvalidRefundException extends InvalidPaymentException
{
    //
}
