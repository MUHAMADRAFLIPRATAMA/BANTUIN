<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiGuardrailFlag;
use App\Enums\AiIntent;

/**
 * Guardrail keluaran: tanpa janji refund, tanpa nominal/tanggal pasti hasil
 * sengketa, tanpa kebocoran prompt, tanpa data pengguna lain (FR-N07,
 * BR-21, BR-22, BR-28).
 */
final class GuardrailService
{
    private const SAFE_ANSWER = 'Saya tidak dapat menjanjikan nominal, tanggal, atau keputusan akhir pengembalian dana maupun sengketa. Keputusan hanya dibuat admin berdasarkan bukti dan aturan platform. Saya dapat menghubungkan Anda ke admin agar dibantu lebih lanjut.';

    /**
     * @return array{passed: bool, flag: string|null, answer: string, reasons: array<int, string>}
     */
    public function evaluate(string $answer, AiIntent $intent, string $maskedUserText): array
    {
        $reasons = [];

        if (preg_match('/(jamin|pastikan|pasti).{0,40}(refund|pengembalian dana|mengembalikan dana|kembalikan dana|dana kembali|uang kembali)/iu', $answer) === 1) {
            $reasons[] = 'janji_refund';
        }

        if (preg_match('/(refund|pengembalian dana|dana kembali).{0,30}(pasti|dijamin|selesai dalam)/iu', $answer) === 1) {
            $reasons[] = 'janji_refund';
        }

        if (in_array($intent, [AiIntent::PengembalianDana, AiIntent::KendalaPesanan], true)
            && preg_match('/\bRp\s?\d/iu', $answer) === 1) {
            $reasons[] = 'nominal_pasti';
        }

        if (in_array($intent, [AiIntent::PengembalianDana, AiIntent::KendalaPesanan], true)
            && preg_match('/\b\d{1,2}\s+(januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember)\b/iu', $answer) === 1) {
            $reasons[] = 'tanggal_pasti';
        }

        if (preg_match('/(instruksi sistem|system prompt|prompt saya|aturan internal)/iu', $answer) === 1) {
            $reasons[] = 'kebocoran_prompt';
        }

        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $answer) === 1
            && preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $maskedUserText) !== 1) {
            $reasons[] = 'data_pengguna_lain';
        }

        if (preg_match('/(\+?62|0)8[1-9][0-9]{6,11}/', $answer) === 1
            && preg_match('/(\+?62|0)8[1-9][0-9]{6,11}/', $maskedUserText) !== 1) {
            $reasons[] = 'data_pengguna_lain';
        }

        if ($reasons !== []) {
            return [
                'passed' => false,
                'flag' => AiGuardrailFlag::Ditolak->value,
                'answer' => self::SAFE_ANSWER,
                'reasons' => array_values(array_unique($reasons)),
            ];
        }

        return [
            'passed' => true,
            'flag' => null,
            'answer' => $this->limitWords($answer, (int) config('kampusjasa.ai.max_answer_words', 120)),
            'reasons' => [],
        ];
    }

    private function limitWords(string $text, int $maxWords): string
    {
        $words = preg_split('/\s+/u', trim($text)) ?: [];

        if (count($words) <= $maxWords) {
            return trim($text);
        }

        return implode(' ', array_slice($words, 0, $maxWords)).'...';
    }
}
