<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * A driver whose gateway settles a verified payment on request.
 */
interface Settleable
{
    /**
     * Settle the verified payment.
     *
     * @throws InvalidPaymentException
     */
    public function settle(): ReceiptInterface;
}
