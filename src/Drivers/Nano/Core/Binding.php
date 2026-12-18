<?php

namespace Shetabit\Multipay\Drivers\Nano\Core;

use InvalidArgumentException;

/**
 * Binds a send block to one invoice through its representative: option C of the xno-binding v1 standard.
 *
 * @see https://github.com/dhyabi2/xno-call-binding/blob/1721a113d6e9/docs/BINDING-STANDARD.md
 */
final class Binding
{
    private const DOMAIN = 'xno-binding/v1/rep|';

    /**
     * The commitment to the order, the account and the amount in raw: SHA-256 as hex.
     *
     * @throws InvalidArgumentException when the amount is not a raw amount
     */
    public static function commitmentHex(string $orderId, string $payTo, string $priceRaw): string
    {
        $priceRaw = Amount::normalizeRaw($priceRaw);

        return hash('sha256', self::DOMAIN . $orderId . '|' . $payTo . '|' . $priceRaw);
    }

    /**
     * The representative the send block of the invoice has to carry: the commitment as a `nano_` account.
     *
     * @throws InvalidArgumentException when the amount is not a raw amount
     */
    public static function representativeAccount(string $orderId, string $payTo, string $priceRaw): string
    {
        return Address::fromPublicKey(self::commitmentHex($orderId, $payTo, $priceRaw));
    }
}
