<?php

declare(strict_types=1);

namespace App\Enums;

enum EscrowStatus: string
{
    case Ditahan = 'DITAHAN';
    case Dilepas = 'DILEPAS';
    case Dibekukan = 'DIBEKUKAN';
    case Dikembalikan = 'DIKEMBALIKAN';

    public function label(): string
    {
        return match ($this) {
            self::Ditahan => 'Dana Ditahan',
            self::Dilepas => 'Dana Dilepas',
            self::Dibekukan => 'Dana Dibekukan',
            self::Dikembalikan => 'Dana Dikembalikan',
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Ditahan => in_array($target, [self::Dilepas, self::Dibekukan, self::Dikembalikan], true),
            self::Dibekukan => in_array($target, [self::Dilepas, self::Dikembalikan], true),
            self::Dilepas, self::Dikembalikan => false,
        };
    }
}
