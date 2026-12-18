<?php

namespace Shetabit\Multipay\Tests\Drivers;

use Shetabit\Multipay\Drivers\Nano\ClaimStore;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * A claim store that all its instances share, like a table of the application.
 */
class MemoryClaimStore implements ClaimStore
{
    /** @var array<string, string> the order every claimed block paid */
    public static array $claims = [];

    public function claim(string $blockHash, string $orderId): bool
    {
        if (isset(self::$claims[$blockHash])) {
            if (self::$claims[$blockHash] === $orderId) {
                return false;
            }

            throw new InvalidPaymentException('This Nano block was already used to pay another invoice.');
        }

        if (in_array($orderId, self::$claims, true)) {
            throw new InvalidPaymentException('This invoice was already paid by another Nano block.');
        }

        self::$claims[$blockHash] = $orderId;

        return true;
    }
}
