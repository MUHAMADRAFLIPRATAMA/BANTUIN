<?php

declare(strict_types=1);

namespace App\Enums;

enum StatusCocok: string
{
    case Belum = 'belum';
    case Cocok = 'cocok';
    case TidakCocok = 'tidak_cocok';
    case DisetujuiManual = 'disetujui_manual';

    public function label(): string
    {
        return match ($this) {
            self::Belum => 'Belum Diperiksa',
            self::Cocok => 'Nama Cocok',
            self::TidakCocok => 'Nama Tidak Cocok',
            self::DisetujuiManual => 'Disetujui Manual Admin',
        };
    }

    public function canReceivePayout(): bool
    {
        return in_array($this, [self::Cocok, self::DisetujuiManual], true);
    }
}
