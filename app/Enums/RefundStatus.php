<?php

declare(strict_types=1);

namespace App\Enums;

enum RefundStatus: string
{
    case Diminta = 'DIMINTA';
    case Diproses = 'DIPROSES';
    case Berhasil = 'BERHASIL';
    case Gagal = 'GAGAL';

    public function label(): string
    {
        return match ($this) {
            self::Diminta => 'Diminta',
            self::Diproses => 'Diproses',
            self::Berhasil => 'Berhasil',
            self::Gagal => 'Gagal',
        };
    }
}
