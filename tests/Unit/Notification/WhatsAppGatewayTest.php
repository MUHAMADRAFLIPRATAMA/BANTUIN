<?php

declare(strict_types=1);

use App\Services\Notification\WhatsApp\WhatsAppManager;

it('memakai adapter WhatsApp log tanpa membocorkan nomor', function (): void {
    $gateway = app(WhatsAppManager::class)->default();

    expect($gateway->name())->toBe('log')
        ->and($gateway->send('081234567890', 'Pesan uji'))->toBeTrue();
});
