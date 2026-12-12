<?php

declare(strict_types=1);

namespace App\Enums;

enum DisputeStatus: string
{
    case Diajukan = 'DIAJUKAN';
    case Diproses = 'DIPROSES';
    case Diputuskan = 'DIPUTUSKAN';
    case Ditutup = 'DITUTUP';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Diproses => 'Diproses',
            self::Diputuskan => 'Diputuskan',
            self::Ditutup => 'Ditutup',
        };
    }
}
