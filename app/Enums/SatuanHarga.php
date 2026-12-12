<?php

declare(strict_types=1);

namespace App\Enums;

enum SatuanHarga: string
{
    case PerJam = 'per_jam';
    case PerHari = 'per_hari';
    case PerProyek = 'per_proyek';

    public function label(): string
    {
        return match ($this) {
            self::PerJam => 'Per Jam',
            self::PerHari => 'Per Hari',
            self::PerProyek => 'Per Proyek',
        };
    }
}
