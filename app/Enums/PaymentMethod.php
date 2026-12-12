<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case VirtualAccount = 'va';
    case Qris = 'qris';
    case EWallet = 'ewallet';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::VirtualAccount => 'Virtual Account',
            self::Qris => 'QRIS',
            self::EWallet => 'E-Wallet',
            self::Card => 'Kartu Kredit/Debit',
        };
    }
}
