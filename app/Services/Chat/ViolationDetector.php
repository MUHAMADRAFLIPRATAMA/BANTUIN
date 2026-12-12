<?php

declare(strict_types=1);

namespace App\Services\Chat;

/**
 * Deteksi nomor rekening/telepon dan ajakan transaksi di luar platform
 * (FR-H09, BR-15, FR-M09).
 */
final class ViolationDetector
{
    private const INVITATION_KEYWORDS = [
        'transfer langsung',
        'bayar di luar',
        'di luar aplikasi',
        'di luar platform',
        'rekening saya',
        'nomor rekening',
        'wa saya',
        'whatsapp saya',
        'chat pribadi',
        'inbox saya',
        'cod saja',
        'tanpa aplikasi',
    ];

    /**
     * @return array{jenis: string, tingkat: string, bukti: string}|null
     */
    public function detect(string $text): ?array
    {
        $lower = mb_strtolower($text);

        foreach (self::INVITATION_KEYWORDS as $keyword) {
            if (str_contains($lower, $keyword)) {
                return [
                    'jenis' => 'transaksi_luar_platform',
                    'tingkat' => 'sedang',
                    'bukti' => 'Ajakan transaksi di luar platform: "'.$keyword.'"',
                ];
            }
        }

        if (preg_match('/(\+?62|0)8[1-9][0-9]{6,11}/', $text) === 1) {
            return [
                'jenis' => 'berbagi_nomor_telepon',
                'tingkat' => 'ringan',
                'bukti' => 'Nomor telepon terdeteksi pada percakapan.',
            ];
        }

        $withoutPhone = preg_replace('/(\+?62|0)8[1-9][0-9]{6,11}/', '', $text) ?? '';

        if (preg_match('/\b[0-9]{10,16}\b/', $withoutPhone) === 1) {
            return [
                'jenis' => 'berbagi_nomor_rekening',
                'tingkat' => 'ringan',
                'bukti' => 'Nomor rekening terdeteksi pada percakapan.',
            ];
        }

        return null;
    }
}
