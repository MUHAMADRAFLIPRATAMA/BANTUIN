<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Models\Pesanan;

/**
 * Kode pesanan enam karakter tanpa huruf/angka ambigu (FR-F09).
 */
final class OrderCodeGenerator
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function generate(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = '';

            for ($i = 0; $i < 6; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }

            if (! Pesanan::query()->where('kode', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Gagal membuat kode pesanan unik.');
    }
}
