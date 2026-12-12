<?php

declare(strict_types=1);

namespace App\Services\Payment\Dto;

use App\Enums\PayoutStatus;

final readonly class DisbursementResult
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $reference,
        public PayoutStatus $status,
        public array $raw = [],
    ) {}
}
