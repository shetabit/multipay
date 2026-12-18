<?php

namespace Shetabit\Multipay\Exceptions;

use BadMethodCallException;
use Shetabit\Multipay\Constants\Feature;

class FeatureNotSupportedException extends BadMethodCallException
{
    /**
     * FeatureNotSupportedException constructor.
     *
     * @param string $driver name of the payment driver
     */
    public function __construct(
        public readonly string $driver,
        public readonly Feature $feature,
    ) {
        parent::__construct(sprintf('The "%s" driver does not support the "%s" feature.', $driver, $feature->value));
    }
}
