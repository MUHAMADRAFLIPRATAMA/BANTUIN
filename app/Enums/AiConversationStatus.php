<?php

declare(strict_types=1);

namespace App\Enums;

enum AiConversationStatus: string
{
    case Aktif = 'AKTIF';
    case Dieskalasi = 'DIESKALASI';
    case Ditutup = 'DITUTUP';
    case Ditinggalkan = 'DITINGGALKAN';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Dieskalasi => 'Dieskalasi',
            self::Ditutup => 'Ditutup',
            self::Ditinggalkan => 'Ditinggalkan',
        };
    }
}
