<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Escrow;
use App\Models\TransaksiPembayaran;
use App\Services\Orders\OrderService;
use App\Services\Payment\PaymentService;
use App\Support\Time;

it('dapat mengganti vendor gateway tanpa mengubah tabel pesanan dan escrow', function (): void {
    config()->set('kampusjasa.payments.default_gateway', 'mock');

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

    $transaksi = app(PaymentService::class)->createForOrder(
        $pesanan->fresh(),
        $user,
        PaymentMethod::VirtualAccount,
    );

    expect($transaksi->vendor)->toBe('mock');

    $timestamp = (string) time();
    $body = json_encode(['trx_id' => $transaksi->referensi_gateway, 'state' => 'paid'], JSON_THROW_ON_ERROR);
    $secret = (string) config('kampusjasa.payments.webhook_secret');

    $this->call('POST', '/api/webhooks/payments/mock', [], [], [], [
        'HTTP_X_MOCK_TIMESTAMP' => $timestamp,
        'HTTP_X_MOCK_SIGNATURE' => hash_hmac('sha256', $body.'|'.$timestamp, $secret),
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertOk();

    expect($pesanan->fresh()->status)->toBe(OrderStatus::Diproses)
        ->and(Escrow::query()->where('pesanan_id', $pesanan->id)->exists())->toBeTrue()
        ->and(TransaksiPembayaran::query()->firstOrFail()->vendor)->toBe('mock');
});

it('menolak tanda tangan mock yang salah', function (): void {
    config()->set('kampusjasa.payments.default_gateway', 'mock');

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

    $transaksi = app(PaymentService::class)->createForOrder($pesanan->fresh(), $user, PaymentMethod::Qris);

    $body = json_encode(['trx_id' => $transaksi->referensi_gateway, 'state' => 'paid'], JSON_THROW_ON_ERROR);

    $this->call('POST', '/api/webhooks/payments/mock', [], [], [], [
        'HTTP_X_MOCK_TIMESTAMP' => (string) time(),
        'HTTP_X_MOCK_SIGNATURE' => 'salah',
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertStatus(401);

    expect($pesanan->fresh()->status)->toBe(OrderStatus::MenungguBayar);
});

it('tidak menyimpan data kartu pada transaksi', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    makePaidOrder($user, $jasa);

    $transaksi = TransaksiPembayaran::query()->firstOrFail();
    $attributes = $transaksi->getAttributes();

    expect($attributes)->not->toHaveKey('card_number')
        ->and($attributes)->not->toHaveKey('cvv');
});
