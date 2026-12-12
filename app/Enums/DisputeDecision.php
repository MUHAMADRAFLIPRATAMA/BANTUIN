<?php

declare(strict_types=1);

namespace App\Enums;

enum DisputeDecision: string
{
    case RefundPenuh = 'refund_penuh';
    case RefundSebagian = 'refund_sebagian';
    case LanjutKerja = 'lanjut_kerja';

    public function label(): string
    {
        return match ($this) {
            self::RefundPenuh => 'Pengembalian Dana Penuh',
            self::RefundSebagian => 'Pengembalian Dana Sebagian',
            self::LanjutKerja => 'Pekerjaan Dilanjutkan',
        };
    }
}
