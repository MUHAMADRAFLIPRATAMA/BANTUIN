<?php

declare(strict_types=1);

namespace App\Enums;

enum AppealStatus: string
{
    case TidakAda = 'tidak_ada';
    case Diajukan = 'diajukan';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::TidakAda => 'Tidak Ada',
            self::Diajukan => 'Diajukan',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
        };
    }
}
