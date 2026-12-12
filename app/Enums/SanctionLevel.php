<?php

declare(strict_types=1);

namespace App\Enums;

enum SanctionLevel: string
{
    case Peringatan = 'peringatan';
    case Pembatasan = 'pembatasan';
    case Penangguhan = 'penangguhan';
    case Blokir = 'blokir';

    public function label(): string
    {
        return match ($this) {
            self::Peringatan => 'Peringatan',
            self::Pembatasan => 'Pembatasan Fitur',
            self::Penangguhan => 'Penangguhan Sementara',
            self::Blokir => 'Blokir Permanen',
        };
    }
}
