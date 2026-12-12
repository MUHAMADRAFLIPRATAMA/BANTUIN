<?php

declare(strict_types=1);

namespace App\Services\Payment\Dto;

use App\Enums\PaymentStatus;
use Carbon\CarbonInterface;

final readonly class GatewayTransactionStatus
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $reference,
        public PaymentStatus $status,
        public ?CarbonInterface $paidAt = null,
        public int $mdr = 0,
        public array $raw = [],
    ) {}
}
