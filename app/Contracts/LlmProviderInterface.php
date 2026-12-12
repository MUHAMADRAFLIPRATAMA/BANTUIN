<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Services\Llm\Dto\LlmResponse;

/**
 * Kontrak vendor-agnostic untuk penyedia model bahasa (NFR-33).
 */
interface LlmProviderInterface
{
    public function name(): string;

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     */
    public function generate(array $messages, array $options = []): LlmResponse;
}
