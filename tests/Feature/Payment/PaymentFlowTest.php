<?php

declare(strict_types=1);

use App\Enums\EscrowStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\Escrow;
use App\Models\GatewayCallbackLog;
use App\Models\Jasa;
use App\Models\Pesanan;
use App\Models\Refund;
use App\Models\SaldoPenyedia;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\Orders\OrderService;
use App\Services\Payment\Adapters\SandboxGatewayAdapter;
use App\Services\Payment\PaymentService;
use App\Support\Time;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

function sandboxWebhook(string $reference, string $status = 'BERHASIL', ?int $timestamp = null, string $event = 'payment.status'): array
{
    $ts = (string) ($timestamp ?? time());
    $body = json_encode(['reference' => $reference, 'status' => $status, 'event' => $event], JSON_THROW_ON_ERROR);
    $secret = (string) config('kampusjasa.payments.webhook_secret');

    return [
        'body' => $body,
        'headers' => [
            'HTTP_X_SANDBOX_TIMESTAMP' => $ts,
            'HTTP_X_SANDBOX_SIGNATURE' => hash_hmac('sha256', $ts.'.'.$body, $secret),
            'CONTENT_TYPE' => 'application/json',
        ],
    ];
}

function postWebhook(string $vendor, array $payload): TestResponse
{
    return test()->call('POST', '/api/webhooks/payments/'.$vendor, [], [], [], $payload['headers'], $payload['body']);
}

function prepareAcceptedOrder(User $user, Jasa $jasa): Pesanan
{
    acceptTerms($user);

    $area = $jasa->area()->with('titikTemu')->firstOrFail();
    $schedule = Time::nowWib()->addDay()->setTime(10, 0);

    $orders = app(OrderService::class);

    $pesanan = $orders->createFromService($user, $jasa, [
        'jadwal_mulai' => $schedule->toIso8601String(),
        'titik_temu_id' => $area->titikTemu->public_id,
    ]);

    return $orders->accept($pesanan, $jasa->penyedia);
}

it('membuat transaksi pembayaran secara idempoten', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = prepareAcceptedOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');

    $first = $this->withHeader('Idempotency-Key', 'pay-key-0001')
        ->postJson('/api/orders/'.$pesanan->public_id.'/payment', ['metode' => 'qris']);

    $first->assertCreated();
    $reference = $first->json('data.referensi_gateway');

    $second = $this->withHeader('Idempotency-Key', 'pay-key-0001')
        ->postJson('/api/orders/'.$pesanan->public_id.'/payment', ['metode' => 'qris']);

    $second->assertStatus(201)->assertHeader('Idempotent-Replayed', 'true');

    expect($second->json('data.referensi_gateway'))->toBe($reference)
        ->and(TransaksiPembayaran::query()->count())->toBe(1);
});

it('memproses pembayaran berhasil, menahan escrow, dan melepas saat ditutup', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = prepareAcceptedOrder($user, $jasa);

    $transaksi = app(PaymentService::class)
        ->createForOrder($pesanan->fresh(), $user, PaymentMethod::Qris);

    $adapter = app(SandboxGatewayAdapter::class);
    $adapter->markPaid($transaksi->referensi_gateway);

    postWebhook('sandbox', sandboxWebhook($transaksi->referensi_gateway))->assertOk();

    $pesanan = $pesanan->fresh();
    $escrow = Escrow::query()->where('pesanan_id', $pesanan->id)->firstOrFail();
    $saldo = SaldoPenyedia::query()->where('penyedia_id', $provider->id)->firstOrFail();

    expect($pesanan->status)->toBe(OrderStatus::Diproses)
        ->and($pesanan->status_bayar)->toBe(PaymentStatus::Berhasil)
        ->and($escrow->status)->toBe(EscrowStatus::Ditahan)
        ->and($escrow->nominal_ditahan)->toBe(25000)
        ->and($escrow->komisi)->toBe(1750)
        ->and($saldo->saldo_tertahan)->toBe(23250)
        ->and($saldo->saldo_tersedia)->toBe(0);

    Storage::fake('local');
    $orders = app(OrderService::class);
    $orders->startWork($pesanan->fresh(), $provider);
    $orders->finishWork($pesanan->fresh(), $provider, UploadedFile::fake()->image('bukti.jpg'));

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/orders/'.$pesanan->public_id.'/confirm')->assertOk();

    $saldo->refresh();

    expect($escrow->fresh()->status)->toBe(EscrowStatus::Dilepas)
        ->and($saldo->saldo_tersedia)->toBe(23250)
        ->and($saldo->saldo_tertahan)->toBe(0);
});

it('tidak menggandakan saldo saat webhook dikirim ulang', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = prepareAcceptedOrder($user, $jasa);

    $transaksi = app(PaymentService::class)
        ->createForOrder($pesanan->fresh(), $user, PaymentMethod::Qris);

    $adapter = app(SandboxGatewayAdapter::class);
    $adapter->markPaid($transaksi->referensi_gateway);

    $payload = sandboxWebhook($transaksi->referensi_gateway);

    postWebhook('sandbox', $payload)->assertOk();
    postWebhook('sandbox', $payload)->assertOk();

    expect(Escrow::query()->count())->toBe(1)
        ->and(SaldoPenyedia::query()->where('penyedia_id', $provider->id)->firstOrFail()->saldo_tertahan)->toBe(23250);
});

it('menolak webhook dengan tanda tangan palsu dan tetap mencatat muatan', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = prepareAcceptedOrder($user, $jasa);

    $transaksi = app(PaymentService::class)
        ->createForOrder($pesanan->fresh(), $user, PaymentMethod::Qris);

    $body = json_encode(['reference' => $transaksi->referensi_gateway, 'status' => 'BERHASIL'], JSON_THROW_ON_ERROR);

    postWebhook('sandbox', [
        'body' => $body,
        'headers' => [
            'HTTP_X_SANDBOX_TIMESTAMP' => (string) time(),
            'HTTP_X_SANDBOX_SIGNATURE' => 'palsu',
            'CONTENT_TYPE' => 'application/json',
        ],
    ])->assertStatus(401);

    expect(GatewayCallbackLog::query()->where('tanda_tangan_valid', false)->count())->toBe(1)
        ->and($pesanan->fresh()->status)->toBe(OrderStatus::MenungguBayar)
        ->and(Escrow::query()->count())->toBe(0);
});

it('menolak webhook dengan cap waktu kedaluwarsa', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = prepareAcceptedOrder($user, $jasa);

    $transaksi = app(PaymentService::class)
        ->createForOrder($pesanan->fresh(), $user, PaymentMethod::Qris);

    postWebhook('sandbox', sandboxWebhook($transaksi->referensi_gateway, 'BERHASIL', time() - 600))
        ->assertStatus(401);

    expect($pesanan->fresh()->status)->toBe(OrderStatus::MenungguBayar);
});

it('mengembalikan dana penuh saat pembeli membatalkan lebih dari 24 jam', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $pesanan->forceFill(['jadwal_mulai' => now()->addDays(3)])->save();

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/orders/'.$pesanan->public_id.'/cancel', [
        'alasan' => 'Rencana berubah jauh sebelum jadwal.',
    ])->assertOk();

    $refund = Refund::query()->firstOrFail();

    expect($refund->status)->toBe(RefundStatus::Berhasil)
        ->and($refund->nominal)->toBe(25000)
        ->and(Escrow::query()->firstOrFail()->status)->toBe(EscrowStatus::Dikembalikan)
        ->and(TransaksiPembayaran::query()->firstOrFail()->status)->toBe(PaymentStatus::Dikembalikan)
        ->and(SaldoPenyedia::query()->where('penyedia_id', $provider->id)->firstOrFail()->saldo_tersedia)->toBe(0);
});

it('memberi kompensasi penyedia saat pembeli membatalkan kurang dari 24 jam', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $pesanan->forceFill(['jadwal_mulai' => now()->addHours(6)])->save();

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/orders/'.$pesanan->public_id.'/cancel', [
        'alasan' => 'Mendadak tidak bisa hadir.',
    ])->assertOk();

    $refund = Refund::query()->firstOrFail();
    $saldo = SaldoPenyedia::query()->where('penyedia_id', $provider->id)->firstOrFail();

    expect($refund->nominal)->toBe(12500)
        ->and($refund->jenis->value)->toBe('SEBAGIAN')
        ->and($pesanan->fresh()->kompensasi_penyedia)->toBe(11625)
        ->and($saldo->saldo_tersedia)->toBe(11625)
        ->and($saldo->saldo_tertahan)->toBe(0);
});

it('membekukan escrow dan saldo saat chargeback', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $transaksi = TransaksiPembayaran::query()->firstOrFail();

    postWebhook('sandbox', sandboxWebhook($transaksi->referensi_gateway, 'DIKEMBALIKAN', null, 'chargeback'))
        ->assertOk();

    $saldo = SaldoPenyedia::query()->where('penyedia_id', $provider->id)->firstOrFail();

    expect($pesanan->fresh()->status)->toBe(OrderStatus::Dibekukan)
        ->and(Escrow::query()->firstOrFail()->status)->toBe(EscrowStatus::Dibekukan)
        ->and($saldo->saldo_diblokir)->toBe(23250);
});

it('menerbitkan kuitansi PDF', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');

    $response = $this->get('/api/orders/'.$pesanan->public_id.'/receipt');

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

it('menolak pengguna lain melihat status pembayaran', function (): void {
    $user = makeUser();
    $other = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($other, 'sanctum');
    $this->getJson('/api/orders/'.$pesanan->public_id.'/payment')->assertStatus(403);
});
