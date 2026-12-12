<?php

declare(strict_types=1);

namespace App\Enums;

enum VoucherTipe: string
{
    case Nominal = 'nominal';
    case Persen = 'persen';

    public function label(): string
    {
        return match ($this) {
            self::Nominal => 'Nominal',
            self::Persen => 'Persentase',
        };
    }
}
