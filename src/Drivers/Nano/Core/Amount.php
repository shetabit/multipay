<?php

namespace Shetabit\Multipay\Drivers\Nano\Core;

use InvalidArgumentException;

/**
 * Amounts in raw, the integer unit of Nano (1 XNO = 10^30 raw), handled as strings so that no float rounds them.
 *
 * @see https://docs.nano.org/protocol-design/distribution-and-units/#unit-dividers
 */
final class Amount
{
    public const RAW_DECIMALS = 30;

    /**
     * The raw of a decimal XNO amount ("0.05" is "50000000000000000000000000000"), refusing digits below one raw.
     *
     * @throws InvalidArgumentException when it is not a decimal, finer than one raw or over 39 digits of raw
     */
    public static function xnoToRaw(string $xno): string
    {
        if (preg_match('/^(\d+)(?:\.(\d+))?$/', trim($xno), $m) !== 1) {
            throw new InvalidArgumentException('A XNO amount is a non-negative decimal.');
        }

        $fraction = $m[2] ?? '';
        if (strlen($fraction) > self::RAW_DECIMALS) {
            throw new InvalidArgumentException('A XNO amount cannot be finer than one raw (10^-30 XNO).');
        }

        $digits = $m[1] . str_pad($fraction, self::RAW_DECIMALS, '0');
        $digits = ltrim($digits, '0');

        if (strlen($digits) > 39) {
            throw new InvalidArgumentException('A XNO amount cannot be more than 39 digits of raw.');
        }

        return $digits === '' ? '0' : $digits;
    }

    /**
     * Whether two raw amounts are the same number.
     *
     * @throws InvalidArgumentException when one of them is not a raw amount
     */
    public static function equals(string $a, string $b): bool
    {
        return self::normalizeRaw($a) === self::normalizeRaw($b);
    }

    /**
     * Whether the value is a raw amount as a node reports it: an integer of 1 to 39 digits.
     */
    public static function isRaw(string $value): bool
    {
        return preg_match('/^\d{1,39}$/', trim($value)) === 1;
    }

    /**
     * The raw amount without leading zeros.
     *
     * @throws InvalidArgumentException when the value is not a raw amount
     */
    public static function normalizeRaw(string $value): string
    {
        if (!self::isRaw($value)) {
            throw new InvalidArgumentException('A raw amount is an integer of 1 to 39 digits.');
        }

        $digits = ltrim(trim($value), '0');

        return $digits === '' ? '0' : $digits;
    }
}
