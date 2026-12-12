<?php

declare(strict_types=1);

namespace App\Enums;

enum Role: string
{
    case User = 'user';
    case Jasa = 'jasa';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::User => 'Pencari Jasa',
            self::Jasa => 'Penyedia Jasa',
            self::Admin => 'Admin',
        };
    }
}
