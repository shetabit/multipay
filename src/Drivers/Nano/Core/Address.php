<?php

namespace Shetabit\Multipay\Drivers\Nano\Core;

use InvalidArgumentException;

/**
 * Nano accounts: `nano_` (or `xrb_`), then the public key and its BLAKE2b checksum in Nano's base32 alphabet.
 *
 * @see https://docs.nano.org/integration-guides/the-basics/#account-public-address
 */
final class Address
{
    private const ALPHABET = '13456789abcdefghijkmnopqrstuwxyz';

    /**
     * Whether the address is well-formed and its checksum matches.
     */
    public static function isValid(string $address): bool
    {
        try {
            self::publicKey($address);
        } catch (InvalidArgumentException) {
            return false;
        }

        return true;
    }

    /**
     * The public key of the account as upper case hex.
     *
     * @throws InvalidArgumentException when the address is malformed or its checksum does not match
     */
    public static function publicKey(string $address): string
    {
        if (preg_match('/^(?:nano|xrb)_([13][13-9a-km-uw-z]{59})$/', trim($address), $matches) !== 1) {
            throw new InvalidArgumentException('This is not a well-formed Nano address.');
        }

        $bits = '';
        foreach (str_split($matches[1]) as $character) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $character)), 5, '0', STR_PAD_LEFT);
        }

        // 52 characters carry 260 bits: four zero bits of padding, then the key.
        $key = self::bytes(substr($bits, 4, 256));
        $checksum = self::bytes(substr($bits, 260, 40));

        if (!hash_equals(strrev(Blake2b::hash($key, 5)), $checksum)) {
            throw new InvalidArgumentException('The checksum of this Nano address does not match.');
        }

        return strtoupper(bin2hex($key));
    }

    /**
     * The `nano_` account of a 32 byte public key given as hex.
     *
     * @throws InvalidArgumentException when the key is not 64 hex characters
     */
    public static function fromPublicKey(string $publicKeyHex): string
    {
        if (preg_match('/^[0-9a-fA-F]{64}$/', $publicKeyHex) !== 1) {
            throw new InvalidArgumentException('A Nano public key is 32 bytes of hex.');
        }

        $key = hex2bin(strtolower($publicKeyHex));
        $checksum = strrev(Blake2b::hash($key, 5));

        $bits = str_repeat('0', 4);
        foreach (str_split($key) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        foreach (str_split($checksum) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $account = '';
        foreach (str_split($bits, 5) as $chunk) {
            $account .= self::ALPHABET[(int) bindec($chunk)];
        }

        return 'nano_' . $account;
    }

    /**
     * Whether both addresses are valid and encode the same key, so the `xrb_` and `nano_` forms of an account match.
     */
    public static function matches(string|null $a, string|null $b): bool
    {
        if ($a === null || $b === null || !self::isValid($a) || !self::isValid($b)) {
            return false;
        }

        return self::publicKey($a) === self::publicKey($b);
    }

    /**
     * The bytes of a string of bits.
     */
    private static function bytes(string $bits): string
    {
        $bytes = '';
        foreach (str_split($bits, 8) as $byte) {
            $bytes .= chr((int) bindec($byte));
        }

        return $bytes;
    }
}
