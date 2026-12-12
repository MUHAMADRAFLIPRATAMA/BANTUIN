<?php

declare(strict_types=1);

namespace App\Enums;

enum OtpPurpose: string
{
    case Registrasi = 'registrasi';
    case ResetSandi = 'reset_sandi';
    case UbahEmail = 'ubah_email';
    case UbahRekening = 'ubah_rekening';

    public function label(): string
    {
        return match ($this) {
            self::Registrasi => 'Verifikasi Registrasi',
            self::ResetSandi => 'Pemulihan Kata Sandi',
            self::UbahEmail => 'Perubahan Email',
            self::UbahRekening => 'Perubahan Rekening',
        };
    }

    public function ttlMinutes(): int
    {
        return match ($this) {
            self::Registrasi => 5,
            self::UbahEmail => 5,
            self::UbahRekening => 5,
            self::ResetSandi => 30,
        };
    }
}
