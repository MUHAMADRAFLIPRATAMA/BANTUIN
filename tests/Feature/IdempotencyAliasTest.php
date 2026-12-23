<?php

declare(strict_types=1);

use App\Models\TransaksiPembayaran;
use App\Services\Orders\OrderService;
use App\Support\Time;

it('memakai idempotency key yang sama lintas prefix API', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    acceptTerms($user);

    $area = $jasa->area()->with('titikTemu')->firstOrFail();
    $schedule = Time::nowWib()->addDay()->setTime(10, 0);
    $orders = app(OrderService::class);
    $pesanan = $orders->createFromService($user, $jasa, [
        'jadwal_mulai' => $schedule->toIso8601String(),
        'titik_temu_id' => $area->titikTemu->public_id,
    ]);
    $orders->accept($pesanan, $provider);

    $this->actingAs($user, 'sanctum');

    $first = $this->withHeader('Idempotency-Key', 'alias-key-0001')
        ->postJson('/api/v1/orders/'.$pesanan->public_id.'/payment', ['metode' => 'qris']);

    $first->assertCreated();

    $second = $this->withHeader('Idempotency-Key', 'alias-key-0001')
        ->postJson('/api/orders/'.$pesanan->public_id.'/payment', ['metode' => 'qris']);

    $second->assertCreated()->assertHeader('Idempotent-Replayed', 'true');
    expect(TransaksiPembayaran::query()->count())->toBe(1);
});
