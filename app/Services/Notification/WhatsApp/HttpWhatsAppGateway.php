<?php

declare(strict_types=1);

namespace App\Services\Notification\WhatsApp;

use App\Contracts\WhatsAppGatewayInterface;
use Illuminate\Support\Facades\Http;

/**
 * Adapter WhatsApp generik berbasis HTTP; konfigurasi vendor dari env.
 */
final class HttpWhatsAppGateway implements WhatsAppGatewayInterface
{
    public function name(): string
    {
        return 'http';
    }

    public function send(string $to, string $message): bool
    {
        $baseUrl = (string) config('services.whatsapp.base_url', '');
        $apiKey = (string) config('services.whatsapp.key', '');

        if ($baseUrl === '') {
            return false;
        }

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout(8)
            ->post(rtrim($baseUrl, '/').'/messages', [
                'to' => $to,
                'message' => $message,
            ]);

        return $response->successful();
    }
}
