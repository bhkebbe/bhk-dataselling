<?php

namespace App\Services\Epin;

use RuntimeException;

class EpinPinSecurityService
{
    public function normalize(string $pin): string
    {
        $pin = trim($pin);

        if ($pin === '' || strlen($pin) > 500) {
            throw new RuntimeException('Invalid E-PIN value.');
        }

        return $pin;
    }

    public function fingerprint(string $pin): string
    {
        $key = config('epin.lookup_key');

        if (
            !is_string($key) ||
            strlen($key) !== 64 ||
            !ctype_xdigit($key)
        ) {
            throw new RuntimeException(
                'The E-PIN lookup key is missing or invalid.'
            );
        }

        $binaryKey = hex2bin($key);

        if ($binaryKey === false) {
            throw new RuntimeException('Invalid E-PIN lookup key.');
        }

        return hash_hmac(
            'sha256',
            'epin:' . $this->normalize($pin),
            $binaryKey
        );
    }
}
