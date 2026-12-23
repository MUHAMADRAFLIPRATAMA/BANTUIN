<?php

declare(strict_types=1);

use App\Enums\PaymentStatus;
use App\Models\GatewayCallbackLog;
use App\Models\TransaksiPembayaran;

it('menolak vendor webhook yang tidak dikenal dengan 404', function (): void {
    $this->postJson('/api/v1/webhooks/payments/unknown', [])
        ->assertNotFound()
        ->assertJsonPath('code', 'GATEWAY_UNKNOWN');
});

it('tidak memproses reference transaksi dari vendor lain', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    makePaidOrder($user, $jasa);

    $transaction = TransaksiPembayaran::query()->firstOrFail();
    $transaction->forceFill([
        'vendor' => 'sandbox',
        'status' => PaymentStatus::Menunggu,
    ])->save();

    $timestamp = (string) time();
    $body = json_encode([
        'trx_id' => $transaction->referensi_gateway,
        'state' => 'paid',
    ], JSON_THROW_ON_ERROR);
    $secret = (string) config('kampusjasa.payments.webhook_secret');

    $this->call('POST', '/api/v1/webhooks/payments/mock', [], [], [], [
        'HTTP_X_MOCK_TIMESTAMP' => $timestamp,
        'HTTP_X_MOCK_SIGNATURE' => hash_hmac('sha256', $body.'|'.$timestamp, $secret),
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertOk();

    expect($transaction->fresh()->status)->toBe(PaymentStatus::Menunggu)
        ->and(GatewayCallbackLog::query()->orderByDesc('id')->first()->hasil)
        ->toBe('transaksi_tidak_ditemukan');
});
