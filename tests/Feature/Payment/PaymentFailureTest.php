<?php

declare(strict_types=1);

use App\Models\GatewayInsiden;

it('mengembalikan galat aman saat gateway gangguan', function (): void {
    config()->set('kampusjasa.payments.simulate_failure', true);

    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = prepareAcceptedOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');

    $this->withHeader('Idempotency-Key', 'gateway-failure-1')
        ->postJson('/api/orders/'.$pesanan->public_id.'/payment', ['metode' => 'qris'])
        ->assertStatus(502)
        ->assertJsonPath('code', 'GATEWAY_UNAVAILABLE')
        ->assertJsonPath('message', 'Gateway sedang mengalami gangguan (simulasi).');

    expect(GatewayInsiden::query()->count())->toBe(1);
});
