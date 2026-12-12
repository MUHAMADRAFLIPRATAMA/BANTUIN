<?php

declare(strict_types=1);

namespace App\Services\Payment\Dto;

use App\Enums\RefundStatus;

final readonly class RefundResult
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $reference,
        public RefundStatus $status,
        public array $raw = [],
    ) {}
}
