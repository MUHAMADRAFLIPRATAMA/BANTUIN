<?php

declare(strict_types=1);

use App\Enums\ServiceStatus;
use App\Models\GatewayInsiden;

it('tidak mengekspos pesan mentah insiden gateway pada status publik', function (): void {
    GatewayInsiden::create([
        'vendor' => 'sandbox',
        'tipe' => 'polling_gagal',
        'pesan' => 'https://user:secret@example.test/private',
        'terjadi_pada' => now(),
    ]);

    $response = $this->getJson('/api/v1/status');

    $response->assertOk();
    expect($response->json('data.gangguan_aktif.0'))->not->toHaveKey('pesan')
        ->and($response->getContent())->not->toContain('user:secret');
});

it('menyembunyikan availability jasa yang bukan publik', function (): void {
    $provider = makeProvider();
    $jasa = makeService($provider, ['status' => ServiceStatus::Diarsipkan]);

    $this->getJson('/api/v1/services/'.$jasa->public_id.'/availability')
        ->assertNotFound()
        ->assertJsonPath('code', 'NOT_FOUND');
});
