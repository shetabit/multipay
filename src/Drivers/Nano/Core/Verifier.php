<?php

namespace Shetabit\Multipay\Drivers\Nano\Core;

/**
 * Decides whether the `block_info` reply of a node is the payment of an invoice, without a key or a request.
 *
 * @see https://docs.nano.org/commands/rpc-protocol/#block_info
 */
final class Verifier
{
    public const OK = '';

    /**
     * Accept a confirmed send of exactly the amount, to payTo, with the representative of the invoice, seen in time.
     *
     * @param array<string, mixed> $blockInfo the `block_info` reply of the node (json_block=true)
     *
     * @return array{ok: bool, error: string, amount: string|null, payer: string|null}
     */
    public static function verify(
        array $blockInfo,
        string $payTo,
        string $priceRaw,
        string $representativeAccount,
        int $maxAgeSeconds,
        int $now,
    ): array {
        $contents = is_array($blockInfo['contents'] ?? null) ? $blockInfo['contents'] : [];
        $payer = is_string($blockInfo['block_account'] ?? null) ? $blockInfo['block_account'] : null;
        $amountRaw = is_string($blockInfo['amount'] ?? null) ? $blockInfo['amount'] : null;
        $rep = is_string($contents['representative'] ?? null) ? $contents['representative'] : null;
        $dest = is_string($contents['link_as_account'] ?? null) ? $contents['link_as_account'] : null;

        $error = match (true) {
            !self::isConfirmed($blockInfo) => 'The Nano send block is not confirmed yet.',
            ($blockInfo['subtype'] ?? null) !== 'send' || $payer === null => 'The block is not a Nano send.',
            $amountRaw === null || !Amount::isRaw($amountRaw) => 'The block amount is not a raw integer.',
            !Address::matches($dest, $payTo) => 'The send does not pay the configured Nano account.',
            !Amount::equals($amountRaw, $priceRaw) => 'The send amount does not equal the invoice amount in raw.',
            !Address::matches($rep, $representativeAccount)
                => 'The send is not bound to this invoice (representative mismatch).',
            !self::isRecent($blockInfo['local_timestamp'] ?? null, $maxAgeSeconds, $now)
                => 'The send is older than the replay window.',
            default => self::OK,
        };

        if ($error !== self::OK) {
            return ['ok' => false, 'error' => $error, 'amount' => null, 'payer' => null];
        }

        return [
            'ok' => true,
            'error' => self::OK,
            'amount' => Amount::normalizeRaw((string) $amountRaw),
            'payer' => $payer,
        ];
    }

    /**
     * Whether the node reports the block as confirmed.
     *
     * @param array<string, mixed> $blockInfo the `block_info` reply of the node
     */
    public static function isConfirmed(array $blockInfo): bool
    {
        return in_array($blockInfo['confirmed'] ?? null, [true, 'true'], true);
    }

    /**
     * Whether the node saw the block within the given number of seconds of now.
     */
    private static function isRecent(mixed $timestamp, int $maxAgeSeconds, int $now): bool
    {
        if (!is_string($timestamp) && !is_int($timestamp)) {
            return false;
        }
        $timestamp = (string) $timestamp;
        if (!ctype_digit($timestamp) || $timestamp === '0') {
            return false;
        }

        return $now - (int) $timestamp <= $maxAgeSeconds && $now - (int) $timestamp >= -$maxAgeSeconds;
    }
}
