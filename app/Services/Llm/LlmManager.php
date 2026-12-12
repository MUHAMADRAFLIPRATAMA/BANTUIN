<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Contracts\LlmProviderInterface;
use App\Exceptions\LlmException;
use App\Services\Llm\Adapters\FakeLlmAdapter;
use App\Services\Llm\Adapters\HttpLlmAdapter;

final class LlmManager
{
    public function for(?string $provider = null): LlmProviderInterface
    {
        $provider = $provider ?: (string) config('kampusjasa.ai.provider', 'fake');

        return match ($provider) {
            'fake' => app(FakeLlmAdapter::class),
            'http' => app(HttpLlmAdapter::class),
            default => throw new LlmException('Penyedia model tidak dikenal: '.$provider),
        };
    }

    public function default(): LlmProviderInterface
    {
        return $this->for();
    }
}
