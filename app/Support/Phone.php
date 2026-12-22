<?php

namespace App\Support;

// Mobile numbers are stored one way: +256772123456. Uganda is assumed when no country code is typed.
class Phone
{
    public static function normalize(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        $plus = str_starts_with($raw, '+') || str_starts_with($raw, '00');
        $digits = preg_replace('/\D+/', '', $raw);

        if (str_starts_with($raw, '00')) {
            $digits = substr($digits, 2);
        }

        if ($digits === '') {
            return null;
        }

        if (! $plus) {
            if (strlen($digits) === 10 && $digits[0] === '0') {
                $digits = '256' . substr($digits, 1);
            } elseif (strlen($digits) === 9 && $digits[0] === '7') {
                $digits = '256' . $digits;
            }
        }

        // Uganda numbers are 12 digits with the code; other countries are accepted as typed with a +.
        if (str_starts_with($digits, '256')) {
            return strlen($digits) === 12 ? '+' . $digits : null;
        }

        return ($plus && strlen($digits) >= 9 && strlen($digits) <= 15) ? '+' . $digits : null;
    }
}