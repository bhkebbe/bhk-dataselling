<?php

namespace App\Services\Data;

use RuntimeException;

class DataVoucherPinService
{
    /**
     * Generate a deterministic, keyed lookup hash for duplicate detection.
     */
    public function hash(string $pin): string
    {
        return hash_hmac(
            'sha256',
            $this->normalize($pin),
            $this->lookupKey()
        );
    }

    /**
     * Generate a domain-separated hash for a voucher serial number.
     */
    public function hashSerial(string $serial): string
    {
        return hash_hmac(
            'sha256',
            'serial:' . $this->normalize($serial),
            $this->lookupKey()
        );
    }

    /**
     * Retrieve and validate the dedicated inventory lookup key.
     */
    private function lookupKey(): string
    {
        $key = (string) config('data_vouchers.lookup_key');

        if (!preg_match('/^[a-f0-9]{64}$/i', $key)) {
            throw new RuntimeException(
                'The dedicated data voucher lookup key is missing or invalid.'
            );
        }

        $decoded = hex2bin($key);

        if ($decoded === false || strlen($decoded) !== 32) {
            throw new RuntimeException(
                'The dedicated data voucher lookup key is invalid.'
            );
        }

        return $decoded;
    }

    /**
     * Normalize a PIN or serial without changing its case or leading zeroes.
     */
    public function normalize(string $pin): string
    {
        $normalized = trim($pin);

        if ($normalized === '') {
            throw new RuntimeException('A voucher PIN cannot be empty.');
        }

        if (strlen($normalized) > 500) {
            throw new RuntimeException('The voucher PIN exceeds the allowed length.');
        }

        return $normalized;
    }
}
