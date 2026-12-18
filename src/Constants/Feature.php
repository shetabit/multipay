<?php

namespace Shetabit\Multipay\Constants;

use Shetabit\Multipay\Contracts\Cancelable;
use Shetabit\Multipay\Contracts\Deliverable;
use Shetabit\Multipay\Contracts\DriverInterface;
use Shetabit\Multipay\Contracts\EligibilityCheckable;
use Shetabit\Multipay\Contracts\Inquirable;
use Shetabit\Multipay\Contracts\Refundable;
use Shetabit\Multipay\Contracts\Reversible;
use Shetabit\Multipay\Contracts\Settleable;
use Shetabit\Multipay\Contracts\Updatable;

/**
 * The optional features a driver can support besides purchase, pay and verify.
 *
 * The value of a feature is the name of the method that runs it, on the
 * payment manager as well as on the driver.
 */
enum Feature: string
{
    case INQUIRY = 'inquiry';
    case CHECK_ELIGIBILITY = 'checkEligibility';
    case SETTLE = 'settle';
    case REVERSE = 'reverse';
    case CANCEL = 'cancel';
    case REFUND = 'refund';
    case DELIVER = 'deliver';
    case UPDATE = 'update';

    /**
     * The contract a driver implements to support the feature.
     *
     * @return class-string
     */
    public function contract(): string
    {
        return match ($this) {
            self::INQUIRY => Inquirable::class,
            self::CHECK_ELIGIBILITY => EligibilityCheckable::class,
            self::SETTLE => Settleable::class,
            self::REVERSE => Reversible::class,
            self::CANCEL => Cancelable::class,
            self::REFUND => Refundable::class,
            self::DELIVER => Deliverable::class,
            self::UPDATE => Updatable::class,
        };
    }

    /**
     * Whether the given driver, or class of a driver, supports the feature.
     *
     * @param DriverInterface|class-string $driver
     */
    public function isSupportedBy(DriverInterface|string $driver): bool
    {
        return is_a($driver, $this->contract(), true);
    }
}
