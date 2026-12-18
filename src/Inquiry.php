<?php

namespace Shetabit\Multipay;

use Shetabit\Multipay\Constants\PaymentStatus;
use Shetabit\Multipay\Traits\HasDetail;

/**
 * The state of a payment, as the gateway reported it to an inquiry.
 *
 * The status is the same for every driver; the details hold the answer of the gateway.
 */
final class Inquiry
{
    use HasDetail;

    /**
     * Inquiry constructor.
     *
     * @param string $driver name of the payment driver
     */
    public function __construct(
        private readonly string $driver,
        private readonly PaymentStatus $status,
    ) {
    }

    /**
     * Retrieve driver's name
     */
    public function getDriver(): string
    {
        return $this->driver;
    }

    /**
     * Retrieve the state of the payment.
     */
    public function getStatus(): PaymentStatus
    {
        return $this->status;
    }
}
