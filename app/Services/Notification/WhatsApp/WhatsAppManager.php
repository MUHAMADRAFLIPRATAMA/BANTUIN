<?php

declare(strict_types=1);

namespace App\Services\Notification\WhatsApp;

use App\Contracts\WhatsAppGatewayInterface;

final class WhatsAppManager
{
    public function default(): WhatsAppGatewayInterface
    {
        return match ((string) config('services.whatsapp.driver', 'log')) {
            'http' => app(HttpWhatsAppGateway::class),
            default => app(LogWhatsAppGateway::class),
        };
    }
}
