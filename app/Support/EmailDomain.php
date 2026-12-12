<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

final class EmailDomain
{
    public static function campusDomain(string $email): ?string
    {
        if (! str_contains($email, '@')) {
            return null;
        }

        $domain = Str::lower(Str::after($email, '@'));

        foreach ((array) config('kampusjasa.kampus.email_domains', []) as $allowed) {
            if ($domain === Str::lower((string) $allowed)) {
                return $domain;
            }
        }

        return null;
    }
}
