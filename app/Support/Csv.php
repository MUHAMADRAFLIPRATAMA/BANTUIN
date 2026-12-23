<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Neutralizes spreadsheet formulas before values are written to CSV.
 */
final class Csv
{
    public static function cell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1 || preg_match('/^\s+[=+\-@]/u', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, mixed>
     */
    public static function row(array $values): array
    {
        return array_map(static fn (mixed $value): mixed => self::cell($value), $values);
    }
}
