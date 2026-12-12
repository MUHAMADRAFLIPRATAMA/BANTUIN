<?php

declare(strict_types=1);

namespace App\Enums;

enum RequestStatus: string
{
    case Terbuka = 'terbuka';
    case Ditutup = 'ditutup';
    case Kedaluwarsa = 'kedaluwarsa';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Terbuka => 'Terbuka',
            self::Ditutup => 'Ditutup',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Selesai => 'Selesai',
        };
    }
}
