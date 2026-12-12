<?php

declare(strict_types=1);

namespace App\Enums;

enum ServiceStatus: string
{
    case Draf = 'draf';
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';
    case Diarsipkan = 'diarsipkan';
    case Disembunyikan = 'disembunyikan';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Aktif => 'Aktif',
            self::Nonaktif => 'Nonaktif',
            self::Diarsipkan => 'Diarsipkan',
            self::Disembunyikan => 'Disembunyikan',
        };
    }

    public function isPubliclyVisible(): bool
    {
        return $this === self::Aktif;
    }
}
