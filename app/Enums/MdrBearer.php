<?php

declare(strict_types=1);

namespace App\Enums;

enum MdrBearer: string
{
    case Platform = 'platform';
    case Penyedia = 'penyedia';
    case Pembeli = 'pembeli';

    public function label(): string
    {
        return match ($this) {
            self::Platform => 'Platform',
            self::Penyedia => 'Penyedia',
            self::Pembeli => 'Pembeli',
        };
    }
}
