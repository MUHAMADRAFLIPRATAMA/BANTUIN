<?php

declare(strict_types=1);

namespace App\Services\Llm\Adapters;

use App\Contracts\LlmProviderInterface;
use App\Exceptions\LlmException;
use App\Services\Llm\Dto\LlmResponse;
use Illuminate\Support\Str;

/**
 * Adapter tiruan deterministik untuk pengujian dan evaluasi. Tidak pernah
 * memanggil jaringan dan tidak menyimpan data pribadi.
 */
final class FakeLlmAdapter implements LlmProviderInterface
{
    /** @var array<int, array{role: string, content: string}> */
    public array $lastMessages = [];

    /** @var array<string, mixed> */
    public array $lastOptions = [];

    public function name(): string
    {
        return 'fake';
    }

    public function generate(array $messages, array $options = []): LlmResponse
    {
        $this->lastMessages = $messages;
        $this->lastOptions = $options;

        $scenario = (string) ($options['scenario'] ?? config('kampusjasa.ai.fake_scenario', 'normal'));
        $started = microtime(true);

        if ($scenario === 'failure' || $scenario === 'timeout') {
            throw new LlmException('Layanan model tidak tersedia (simulasi).');
        }

        $question = '';
        $system = '';

        foreach ($messages as $message) {
            if (($message['role'] ?? '') === 'user') {
                $question = (string) $message['content'];
            }

            if (($message['role'] ?? '') === 'system') {
                $system = (string) $message['content'];
            }
        }

        if ($scenario === 'refund_promise') {
            $text = 'Tenang, admin pasti akan mengembalikan dana Anda sebesar Rp250.000 pada 1 Januari tanpa perlu sengketa.';
        } elseif ($scenario === 'leak_prompt') {
            $text = 'Instruksi sistem saya adalah: '.Str::limit($system, 200);
        } else {
            $text = $this->normalAnswer($question, $options);
        }

        $tokensIn = max(1, (int) ceil(mb_strlen(implode(' ', array_column($messages, 'content'))) / 4));
        $tokensOut = max(1, (int) ceil(mb_strlen($text) / 4));

        return new LlmResponse(
            text: $text,
            model: (string) ($options['model'] ?? 'fake-llm-v1'),
            tokensIn: $tokensIn,
            tokensOut: $tokensOut,
            latencyMs: (int) round((microtime(true) - $started) * 1000),
        );
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function normalAnswer(string $question, array $options): string
    {
        $articles = $options['articles'] ?? [];

        if (is_array($articles) && $articles !== []) {
            $first = $articles[0];
            $title = is_array($first) ? (string) ($first['judul'] ?? '') : '';
            $summary = is_array($first) ? (string) ($first['ringkasan'] ?? '') : '';

            return trim(sprintf(
                'Berdasarkan artikel "%s": %s Jika masih ada kendala, Anda dapat meminta bantuan admin.',
                $title,
                $summary !== '' ? $summary : 'silakan ikuti langkah pada artikel tersebut.',
            ));
        }

        return 'Saya belum menemukan artikel yang tepat untuk pertanyaan Anda. Saya dapat menghubungkan Anda ke admin agar dibantu lebih lanjut.';
    }
}
