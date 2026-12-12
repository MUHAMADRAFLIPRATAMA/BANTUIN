<?php

declare(strict_types=1);

namespace App\Services\Llm\Adapters;

use App\Contracts\LlmProviderInterface;
use App\Exceptions\LlmException;
use App\Services\Llm\Dto\LlmResponse;
use Illuminate\Support\Facades\Http;

/**
 * Adapter generik berbasis HTTP untuk penyedia model kompatibel chat
 * completions. Semua konfigurasi (basis URL, model, kunci) dari environment.
 */
final class HttpLlmAdapter implements LlmProviderInterface
{
    public function name(): string
    {
        return 'http';
    }

    public function generate(array $messages, array $options = []): LlmResponse
    {
        $baseUrl = (string) config('services.llm.base_url', '');
        $apiKey = (string) config('services.llm.key', '');
        $model = (string) ($options['model'] ?? config('services.llm.model', ''));

        if ($baseUrl === '' || $model === '') {
            throw new LlmException('Konfigurasi penyedia model belum lengkap.');
        }

        $started = microtime(true);

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout((int) config('kampusjasa.ai.timeout_seconds', 8))
                ->post(rtrim($baseUrl, '/').'/chat/completions', [
                    'model' => $model,
                    'messages' => $messages,
                    'temperature' => 0.2,
                    'max_tokens' => 400,
                ]);
        } catch (\Throwable $exception) {
            throw new LlmException('Panggilan model gagal: '.$exception->getMessage(), previous: $exception);
        }

        if (! $response->successful()) {
            throw new LlmException('Penyedia model mengembalikan status '.$response->status());
        }

        $text = $response->json('choices.0.message.content');

        if (! is_string($text) || trim($text) === '') {
            throw new LlmException('Penyedia model mengembalikan jawaban kosong.');
        }

        return new LlmResponse(
            text: $text,
            model: $model,
            tokensIn: (int) ($response->json('usage.prompt_tokens') ?? 0),
            tokensOut: (int) ($response->json('usage.completion_tokens') ?? 0),
            latencyMs: (int) round((microtime(true) - $started) * 1000),
        );
    }
}
