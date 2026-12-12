<?php

declare(strict_types=1);

namespace App\Services\Payment\Dto;

use Carbon\CarbonInterface;

final readonly class SettlementEntry
{
    public function __construct(
        public string $reference,
        public int $amount,
        public string $status,
        public CarbonInterface $settledAt,
    ) {}
}
