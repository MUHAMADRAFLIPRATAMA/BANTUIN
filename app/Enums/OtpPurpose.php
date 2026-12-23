<?php

declare(strict_types=1);

namespace App\Enums;

enum OtpPurpose: string
{
    case Registrasi = 'registrasi';
    case ResetSandi = 'reset_sandi';
    case UbahEmail = 'ubah_email';
    case UbahRekening = 'ubah_rekening';
    case HapusAkun = 'hapus_akun';
    case KonfirmasiProfil = 'konfirmasi_profil';

    public function label(): string
    {
        return match ($this) {
            self::Registrasi => 'Verifikasi Registrasi',
            self::ResetSandi => 'Pemulihan Kata Sandi',
            self::UbahEmail => 'Perubahan Email',
            self::UbahRekening => 'Perubahan Rekening',
            self::HapusAkun => 'Hapus Akun',
            self::KonfirmasiProfil => 'Konfirmasi Profil',
        };
    }

    public function ttlMinutes(): int
    {
        return match ($this) {
            self::Registrasi => 5,
            self::UbahEmail => 5,
            self::UbahRekening => 5,
            self::ResetSandi => 30,
            self::HapusAkun => 5,
            self::KonfirmasiProfil => 5,
        };
    }
}
