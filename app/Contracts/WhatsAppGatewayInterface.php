<?php

declare(strict_types=1);

namespace App\Contracts;

interface WhatsAppGatewayInterface
{
    public function name(): string;

    public function send(string $to, string $message): bool;
}
