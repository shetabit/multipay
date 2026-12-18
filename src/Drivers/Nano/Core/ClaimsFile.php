<?php

namespace Shetabit\Multipay\Drivers\Nano\Core;

use Shetabit\Multipay\Drivers\Nano\ClaimStore;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;

/**
 * The default claim store: a file of `HASH\tORDER` lines, read and appended under one exclusive lock.
 */
final class ClaimsFile implements ClaimStore
{
    public function __construct(private readonly string $path)
    {
    }

    /**
     * Record that the block pays the order, unless the file already has the block or the order.
     *
     * @throws InvalidPaymentException
     */
    public function claim(string $blockHash, string $orderId): bool
    {
        $hash = strtoupper(trim($blockHash));
        if (preg_match('/^[0-9A-F]{64}$/', $hash) !== 1) {
            throw new InvalidPaymentException('A Nano block hash is 64 hex characters.');
        }

        if ($orderId === '' || preg_match('/[\t\r\n]/', $orderId) === 1) {
            throw new InvalidPaymentException('An order id for a Nano claim is one line of text.');
        }

        $dir = dirname($this->path);
        if (!is_dir($dir) && !mkdir($dir, 0o700, true) && !is_dir($dir)) {
            throw new InvalidPaymentException('The Nano claims directory could not be created.');
        }

        $handle = fopen($this->path, 'c+b');
        if ($handle === false) {
            throw new InvalidPaymentException('The Nano claims file could not be opened.');
        }

        // One lock over the check and the write, so two requests can not both claim a block.
        try {
            if (!flock($handle, LOCK_EX)) {
                throw new InvalidPaymentException('The Nano claims file could not be locked.');
            }

            [$orders, $blocks] = $this->read($handle);

            if (isset($orders[$hash])) {
                if ($orders[$hash] === $orderId) {
                    return false;
                }

                throw new InvalidPaymentException('This Nano block was already used to pay another invoice.');
            }

            if (isset($blocks[$orderId])) {
                throw new InvalidPaymentException('This invoice was already paid by another Nano block.');
            }

            fseek($handle, 0, SEEK_END);
            if (fwrite($handle, $hash."\t".$orderId."\n") === false || !fflush($handle)) {
                throw new InvalidPaymentException('The Nano claim could not be written.');
            }
            // The claim is on disk before the receipt is handed out.
            fsync($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        return true;
    }

    /**
     * The order of every block and the block of every order in the file.
     *
     * @param resource $handle
     *
     * @return array{0: array<string, string>, 1: array<string, string>}
     */
    private function read($handle): array
    {
        $orders = [];
        $blocks = [];

        rewind($handle);
        while (($line = fgets($handle)) !== false) {
            $parts = explode("\t", rtrim($line, "\r\n"), 2);
            if (count($parts) !== 2) {
                continue;
            }
            [$hash, $order] = $parts;
            $orders[$hash] = $order;
            $blocks[$order] = $hash;
        }

        return [$orders, $blocks];
    }
}
