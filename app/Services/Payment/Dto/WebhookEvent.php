<?php

declare(strict_types=1);

namespace App\Services\Payment\Dto;

use App\Enums\PaymentStatus;

final readonly class WebhookEvent
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public bool $signatureValid,
        public ?string $reference,
        public ?PaymentStatus $status,
        public string $event,
        public array $raw,
    ) {}
}
