<?php

declare(strict_types=1);

namespace App\Enums;

enum UserStatus: string
{
    case Aktif = 'aktif';
    case Ditangguhkan = 'ditangguhkan';
    case Diblokir = 'diblokir';
    case Nonaktif = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Ditangguhkan => 'Ditangguhkan',
            self::Diblokir => 'Diblokir',
            self::Nonaktif => 'Nonaktif',
        };
    }

    public function canTransact(): bool
    {
        return $this === self::Aktif;
    }
}
