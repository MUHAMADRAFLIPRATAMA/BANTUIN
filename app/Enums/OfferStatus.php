<?php

declare(strict_types=1);

namespace App\Enums;

enum OfferStatus: string
{
    case Menunggu = 'menunggu';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';
    case Gugur = 'gugur';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
            self::Gugur => 'Gugur',
        };
    }
}
