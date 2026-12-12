<?php

declare(strict_types=1);

namespace App\Services\Notification\WhatsApp;

use App\Contracts\WhatsAppGatewayInterface;
use App\Support\PhoneNumber;

/**
 * Adapter WhatsApp default: mencatat ke log tanpa mengirim. Nomor disamarkan.
 */
final class LogWhatsAppGateway implements WhatsAppGatewayInterface
{
    public function name(): string
    {
        return 'log';
    }

    public function send(string $to, string $message): bool
    {
        logger()->info('WhatsApp (adapter log)', [
            'to' => substr((string) PhoneNumber::normalize($to), 0, 4).'****',
            'length' => mb_strlen($message),
        ]);

        return true;
    }
}
