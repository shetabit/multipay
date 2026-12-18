<?php

namespace Shetabit\Multipay;

use Shetabit\Multipay\Traits\HasDetail;

/**
 * The answer of a gateway to whether it accepts an invoice.
 *
 * The title and the description are meant to be shown to the payer as they are;
 * the details hold the answer of the gateway.
 */
final class Eligibility
{
    use HasDetail;

    /**
     * Eligibility constructor.
     *
     * @param string $driver name of the payment driver
     */
    public function __construct(
        private readonly string $driver,
        private readonly bool $eligible,
        private readonly string|null $title = null,
        private readonly string|null $description = null,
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
     * Whether the invoice can be paid with the gateway.
     */
    public function isEligible(): bool
    {
        return $this->eligible;
    }

    /**
     * Retrieve the title of the offer of the gateway.
     */
    public function getTitle(): string|null
    {
        return $this->title;
    }

    /**
     * Retrieve the description of the offer of the gateway.
     */
    public function getDescription(): string|null
    {
        return $this->description;
    }
}
