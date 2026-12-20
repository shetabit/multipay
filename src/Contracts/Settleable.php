<?php

namespace Shetabit\Multipay\Contracts;

use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * A driver whose gateway settles a verified payment on request, for example once its goods are delivered.
 */
interface Settleable
{
    /**
     * Settle the verified payment: tell the gateway that it is final, for example because its goods were delivered.
     *
     * @throws InvalidPaymentException
     */
    public function settle(): ReceiptInterface;
}
