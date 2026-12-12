<?php

declare(strict_types=1);

namespace App\Enums;

enum MutasiTipe: string
{
    case KreditEscrow = 'kredit_escrow';
    case DebitRefund = 'debit_refund';
    case KreditKompensasi = 'kredit_kompensasi';
    case DebitPayout = 'debit_payout';
    case BatalPayout = 'batal_payout';
    case BlokirChargeback = 'blokir_chargeback';
    case LepasBlokir = 'lepas_blokir';
    case PelepasanEscrow = 'pelepasan_escrow';
    case Penyesuaian = 'penyesuaian';

    public function label(): string
    {
        return match ($this) {
            self::KreditEscrow => 'Dana Escrow Ditahan',
            self::DebitRefund => 'Pengembalian Dana',
            self::KreditKompensasi => 'Kompensasi Penyedia',
            self::DebitPayout => 'Pencairan Dana',
            self::BatalPayout => 'Pembatalan Pencairan',
            self::BlokirChargeback => 'Pemblokiran Chargeback',
            self::LepasBlokir => 'Pelepasan Blokir',
            self::PelepasanEscrow => 'Pelepasan Escrow ke Saldo',
            self::Penyesuaian => 'Penyesuaian Manual',
        };
    }
}
