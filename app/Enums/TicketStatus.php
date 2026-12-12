<?php

declare(strict_types=1);

namespace App\Enums;

enum TicketStatus: string
{
    case Baru = 'BARU';
    case Diproses = 'DIPROSES';
    case MenungguPengguna = 'MENUNGGU_PENGGUNA';
    case Selesai = 'SELESAI';

    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Baru',
            self::Diproses => 'Diproses',
            self::MenungguPengguna => 'Menunggu Pengguna',
            self::Selesai => 'Selesai',
        };
    }
}
