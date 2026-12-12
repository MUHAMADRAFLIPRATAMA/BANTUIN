<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Waktu disimpan UTC, disajikan ISO 8601 dengan offset zona tampil (WIB).
 * NFR-27.
 */
final class Time
{
    public static function toApi(?CarbonInterface $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return CarbonImmutable::instance($value)
            ->setTimezone((string) config('kampusjasa.display_timezone', 'Asia/Jakarta'))
            ->format('Y-m-d\TH:i:sP');
    }

    public static function nowWib(): CarbonImmutable
    {
        return CarbonImmutable::now((string) config('kampusjasa.display_timezone', 'Asia/Jakarta'));
    }

    public static function fromWib(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, (string) config('kampusjasa.display_timezone', 'Asia/Jakarta'))
            ->setTimezone('UTC');
    }
}
