<?php

declare(strict_types=1);

namespace App\Enums;

enum AiIntent: string
{
    case Pemesanan = 'pemesanan';
    case Pembayaran = 'pembayaran';
    case Pembatalan = 'pembatalan';
    case PengembalianDana = 'pengembalian_dana';
    case KendalaPesanan = 'kendala_pesanan';
    case VerifikasiPenyedia = 'verifikasi_penyedia';
    case SyaratKetentuan = 'syarat_ketentuan';
    case Akun = 'akun';
    case LuarLingkup = 'luar_lingkup';

    public function label(): string
    {
        return match ($this) {
            self::Pemesanan => 'Pemesanan',
            self::Pembayaran => 'Pembayaran',
            self::Pembatalan => 'Pembatalan',
            self::PengembalianDana => 'Pengembalian Dana',
            self::KendalaPesanan => 'Kendala Pesanan',
            self::VerifikasiPenyedia => 'Verifikasi Penyedia',
            self::SyaratKetentuan => 'Syarat dan Ketentuan',
            self::Akun => 'Akun',
            self::LuarLingkup => 'Di Luar Lingkup',
        };
    }
}
