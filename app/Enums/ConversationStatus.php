<?php

declare(strict_types=1);

namespace App\Enums;

enum ConversationStatus: string
{
    case Aktif = 'aktif';
    case Ditutup = 'ditutup';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Ditutup => 'Ditutup',
        };
    }
}
