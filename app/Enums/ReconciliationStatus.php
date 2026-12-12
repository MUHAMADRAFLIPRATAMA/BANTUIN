<?php

declare(strict_types=1);

namespace App\Enums;

enum ReconciliationStatus: string
{
    case Cocok = 'cocok';
    case Selisih = 'selisih';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Cocok => 'Cocok',
            self::Selisih => 'Ada Selisih',
            self::Selesai => 'Selesai Ditangani',
        };
    }
}
