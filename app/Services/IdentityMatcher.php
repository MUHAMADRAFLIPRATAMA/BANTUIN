<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Pencocokan nama pemilik rekening dengan identitas penyedia (FR-B09).
 */
final class IdentityMatcher
{
    public function namesMatch(string $identityName, string $accountName): bool
    {
        $left = $this->normalize($identityName);
        $right = $this->normalize($accountName);

        if ($left === '' || $right === '') {
            return false;
        }

        if ($left === $right) {
            return true;
        }

        similar_text($left, $right, $percent);

        if ($percent >= 80.0) {
            return true;
        }

        $leftTokens = array_values(array_filter(explode(' ', $left)));
        $rightTokens = array_values(array_filter(explode(' ', $right)));

        if ($leftTokens === [] || $rightTokens === []) {
            return false;
        }

        $shared = array_intersect($leftTokens, $rightTokens);

        return count($shared) >= min(2, count($leftTokens), count($rightTokens));
    }

    private function normalize(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $name = preg_replace('/[^a-z\s]/', ' ', $name) ?? '';

        $titles = [
            'moh', 'mohammad', 'muhammad', 'muh', 'ahmad', 'sdr', 'sdri', 'bapak', 'ibu',
            'tn', 'ny', 'nn', 'dr', 'drs', 'prof', 'h', 'hj',
        ];

        $tokens = array_values(array_filter(
            explode(' ', $name),
            static fn (string $token): bool => $token !== '' && ! in_array($token, $titles, true),
        ));

        return implode(' ', $tokens);
    }
}
