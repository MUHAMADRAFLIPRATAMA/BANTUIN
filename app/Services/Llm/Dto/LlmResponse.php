<?php

declare(strict_types=1);

namespace App\Services\Llm\Dto;

final readonly class LlmResponse
{
    public function __construct(
        public string $text,
        public string $model,
        public int $tokensIn,
        public int $tokensOut,
        public int $latencyMs,
    ) {}
}
