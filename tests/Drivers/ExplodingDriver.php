<?php

namespace Shetabit\Multipay\Tests\Drivers;

use LogicException;
use Shetabit\Multipay\Invoice;

/**
 * A driver that fails while it is being constructed, like the drivers that
 * authenticate with their gateway in their constructor when it is not reachable.
 */
class ExplodingDriver extends BarDriver
{
    public function __construct(Invoice $invoice, array|object $settings)
    {
        throw new LogicException('The driver must not be created.');
    }
}
