<?php

declare(strict_types=1);

namespace App\Enums;

enum TermsContext: string
{
    case Registrasi = 'registrasi';
    case PesananPertama = 'pesanan_pertama';
    case PublikasiJasa = 'publikasi_jasa';
    case Pencairan = 'pencairan';
    case Pembaruan = 'pembaruan';

    public function label(): string
    {
        return match ($this) {
            self::Registrasi => 'Registrasi',
            self::PesananPertama => 'Pesanan Pertama',
            self::PublikasiJasa => 'Publikasi Jasa Pertama',
            self::Pencairan => 'Pencairan Pertama',
            self::Pembaruan => 'Pembaruan S&K',
        };
    }
}
