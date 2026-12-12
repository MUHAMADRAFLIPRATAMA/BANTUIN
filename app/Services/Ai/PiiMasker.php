<?php

declare(strict_types=1);

namespace App\Services\Ai;

/**
 * Penyamaran PII sebelum teks dikirim ke penyedia model (FR-N20, NFR-32).
 */
final class PiiMasker
{
    /**
     * @return array{masked: string, types: array<int, string>}
     */
    public function mask(string $text): array
    {
        $types = [];

        $masked = preg_replace_callback(
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
            function () use (&$types): string {
                $types[] = 'email';

                return '[EMAIL]';
            },
            $text,
        ) ?? $text;

        $masked = preg_replace_callback(
            '/(\+?62|0)8[1-9][0-9]{6,11}/',
            function () use (&$types): string {
                $types[] = 'telepon';

                return '[NOMOR_TELEPON]';
            },
            $masked,
        ) ?? $masked;

        $masked = preg_replace_callback(
            '/\b(1[89]|20)[0-9]{6,10}\b/',
            function () use (&$types): string {
                $types[] = 'nim';

                return '[NIM]';
            },
            $masked,
        ) ?? $masked;

        $masked = preg_replace_callback(
            '/\b[0-9]{10,16}\b/',
            function () use (&$types): string {
                $types[] = 'rekening';

                return '[NOMOR_REKENING]';
            },
            $masked,
        ) ?? $masked;

        return ['masked' => $masked, 'types' => array_values(array_unique($types))];
    }
}
