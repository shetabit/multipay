<?php

namespace Shetabit\Multipay\Tests\Drivers;

use LogicException;
use Shetabit\Multipay\Invoice;

/**
 * A driver that fails while it is being constructed, like a custom driver that
 * talks to its gateway in its constructor when the gateway is not reachable.
 */
class ExplodingDriver extends BarDriver
{
    public function __construct(Invoice $invoice, array|object $settings)
    {
        throw new LogicException('The driver must not be created.');
    }
}
