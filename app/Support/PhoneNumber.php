<?php

declare(strict_types=1);

namespace App\Support;

final class PhoneNumber
{
    /**
     * Normalisasi nomor Indonesia ke format 08xxxxxxxxxx.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    public static function hash(?string $value): ?string
    {
        $normalized = self::normalize($value);

        return $normalized === null ? null : hash('sha256', $normalized);
    }
}
