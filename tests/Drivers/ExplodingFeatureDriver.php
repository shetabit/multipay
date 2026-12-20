<?php

namespace Shetabit\Multipay\Tests\Drivers;

use LogicException;
use Shetabit\Multipay\Invoice;

/**
 * A driver that offers every optional feature, and fails while it is being constructed.
 */
class ExplodingFeatureDriver extends FeatureDriver
{
    public function __construct(Invoice $invoice, array|object $settings)
    {
        throw new LogicException('The driver must not be created.');
    }
}
