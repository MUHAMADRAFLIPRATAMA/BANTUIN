<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\QueryException;

final class UniqueViolation
{
    public static function is(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $message = mb_strtolower($exception->getMessage());

        return $sqlState === '23505'
            || (in_array($sqlState, ['23000', '19'], true) && (str_contains($message, 'unique') || str_contains($message, 'duplicate')));
    }
}
