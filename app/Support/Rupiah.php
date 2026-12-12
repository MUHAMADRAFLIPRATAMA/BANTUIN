<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Uang disimpan sebagai bigInteger rupiah tanpa desimal (NFR-27).
 */
final class Rupiah
{
    public static function format(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';

        return $sign.'Rp'.number_format(abs($amount), 0, ',', '.');
    }

    /**
     * Hitung persentase dari nominal, dibulatkan ke bawah (tidak pernah
     * menagih lebih dari persentase yang disepakati).
     */
    public static function percentOf(int $amount, float $percent): int
    {
        return (int) floor($amount * ($percent / 100));
    }

    public static function clamp(int $amount, int $min, int $max): int
    {
        return max($min, min($max, $amount));
    }
}
