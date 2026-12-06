<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Normalises Kenyan mobile numbers to the 2547XXXXXXXX / 2541XXXXXXXX
 * format that Daraja expects.
 */
final class PhoneNumber
{
    public static function normalize(string $input): string
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';

        $normalized = match (true) {
            str_starts_with($digits, '254') && strlen($digits) === 12 => $digits,
            str_starts_with($digits, '0') && strlen($digits) === 10 => '254'.substr($digits, 1),
            strlen($digits) === 9 => '254'.$digits,
            default => null,
        };

        if ($normalized === null || ! preg_match('/^254(7|1)\d{8}$/', $normalized)) {
            throw new InvalidArgumentException("Invalid Kenyan mobile number: {$input}");
        }

        return $normalized;
    }

    public static function isValid(string $input): bool
    {
        try {
            self::normalize($input);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }
}
