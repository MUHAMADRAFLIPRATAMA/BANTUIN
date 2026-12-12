<?php

declare(strict_types=1);

namespace App\Enums;

enum VerificationStatus: string
{
    case Belum = 'belum';
    case Menunggu = 'menunggu';
    case Terverifikasi = 'terverifikasi';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Belum => 'Belum Diverifikasi',
            self::Menunggu => 'Menunggu Verifikasi',
            self::Terverifikasi => 'Terverifikasi',
            self::Ditolak => 'Ditolak',
        };
    }
}
