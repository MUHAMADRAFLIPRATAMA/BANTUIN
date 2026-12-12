<?php

declare(strict_types=1);

namespace App\Enums;

enum RefundType: string
{
    case Penuh = 'PENUH';
    case Sebagian = 'SEBAGIAN';

    public function label(): string
    {
        return match ($this) {
            self::Penuh => 'Pengembalian Dana Penuh',
            self::Sebagian => 'Pengembalian Dana Sebagian',
        };
    }
}
