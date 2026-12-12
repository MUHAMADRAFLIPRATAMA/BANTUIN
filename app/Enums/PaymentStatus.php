<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case Menunggu = 'MENUNGGU';
    case Berhasil = 'BERHASIL';
    case Kedaluwarsa = 'KEDALUWARSA';
    case Gagal = 'GAGAL';
    case Dikembalikan = 'DIKEMBALIKAN';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Pembayaran',
            self::Berhasil => 'Berhasil',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Gagal => 'Gagal',
            self::Dikembalikan => 'Dikembalikan',
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Menunggu => in_array($target, [self::Berhasil, self::Kedaluwarsa, self::Gagal], true),
            self::Berhasil => $target === self::Dikembalikan,
            self::Kedaluwarsa, self::Gagal, self::Dikembalikan => false,
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Kedaluwarsa, self::Gagal, self::Dikembalikan], true);
    }
}
