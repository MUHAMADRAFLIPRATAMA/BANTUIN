<?php

declare(strict_types=1);

namespace App\Services\Payment\Dto;

use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;

final readonly class CreatedTransaction
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $vendor,
        public string $reference,
        public string $paymentUrl,
        public CarbonInterface $expiresAt,
        public PaymentMethod $method,
        public array $raw = [],
    ) {}
}
