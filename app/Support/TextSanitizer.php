<?php

declare(strict_types=1);

namespace App\Support;

final class TextSanitizer
{
    /**
     * Membersihkan teks bebas dari HTML/script dan karakter kontrol sebelum
     * disimpan, tanpa mengubah isi teks biasa (anti-XSS).
     */
    public static function clean(?string $value, int $maxLength = 5000): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = strip_tags($value);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? $text;
        $text = trim($text);

        if (mb_strlen($text) > $maxLength) {
            $text = mb_substr($text, 0, $maxLength);
        }

        return $text;
    }
}
