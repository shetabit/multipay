<?php

namespace Shetabit\Multipay\Drivers\Nano;

use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * Remembers which send block paid which invoice; give the driver one that every server of the application shares.
 */
interface ClaimStore
{
    /**
     * Record that the block, 64 upper case hex characters, pays the order: check and write in one atomic step.
     *
     * @return bool true when the block is recorded now, false when it already paid this order
     *
     * @throws InvalidPaymentException when the block paid another order, or another block paid this order
     */
    public function claim(string $blockHash, string $orderId): bool;
}
