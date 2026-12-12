<?php

declare(strict_types=1);

namespace App\Enums;

enum PayoutStatus: string
{
    case Menunggu = 'MENUNGGU';
    case Disetujui = 'DISETUJUI';
    case Diproses = 'DIPROSES';
    case Berhasil = 'BERHASIL';
    case Gagal = 'GAGAL';
    case Ditolak = 'DITOLAK';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Persetujuan',
            self::Disetujui => 'Disetujui',
            self::Diproses => 'Diproses',
            self::Berhasil => 'Berhasil',
            self::Gagal => 'Gagal',
            self::Ditolak => 'Ditolak',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Berhasil, self::Gagal, self::Ditolak], true);
    }
}
