<?php

namespace App\Services\Data;

use InvalidArgumentException;

class NigerianPhoneNumber
{
    /**
     * Normalize a Nigerian mobile number to the local 11-digit format.
     *
     * Accepted examples:
     * 08012345678
     * 2348012345678
     * +2348012345678
     */
    public function normalize(string $phone): string
    {
        $phone = trim($phone);

        $phone = preg_replace('/[\s().-]+/', '', $phone);

        if (!is_string($phone) || $phone === '') {
            throw new InvalidArgumentException(
                'Please enter a valid Nigerian mobile number.'
            );
        }

        if (str_starts_with($phone, '+234')) {
            $phone = '0' . substr($phone, 4);
        } elseif (str_starts_with($phone, '234')) {
            $phone = '0' . substr($phone, 3);
        }

        if (!preg_match('/^0[7-9][0-1][0-9]{8}$/D', $phone)) {
            throw new InvalidArgumentException(
                'Invalid Nigerian mobile number. Enter a valid 11-digit number.'
            );
        }

        return $phone;
    }
}
