<?php

declare(strict_types=1);

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\RequestStatus;
use App\Jobs\AutoCancelUnpaidOrders;
use App\Jobs\AutoCloseCompletedOrders;
use App\Jobs\AutoRejectUnconfirmedOrders;
use App\Jobs\ExpireServiceRequests;
use App\Jobs\SendScheduleReminders;
use App\Models\Jasa;
use App\Models\Kategori;
use App\Models\Penawaran;
use App\Models\PermintaanJasa;
use App\Models\Pesanan;
use App\Models\StatusPesananLog;
use App\Models\User;
use App\Services\Escrow\EscrowService;
use App\Services\Orders\OrderService;
use App\Services\Orders\OrderStateMachine;
use Illuminate\Support\Str;

function makeOrderRecord(User $user, Jasa $jasa, array $attributes = []): Pesanan
{
    return Pesanan::create(array_merge([
        'kode' => strtoupper(Str::random(6)),
        'user_id' => $user->id,
        'penyedia_id' => $jasa->penyedia_id,
        'jasa_id' => $jasa->id,
        'kategori_id' => $jasa->kategori_id,
        'titik_temu_id' => $jasa->area()->firstOrFail()->titik_temu_id,
        'jadwal_mulai' => now()->addDay(),
        'harga_jasa' => 25000,
        'total' => 25000,
        'status' => OrderStatus::MenungguKonfirmasi,
    ], $attributes));
}

it('menolak otomatis pesanan yang tidak dikonfirmasi dalam 15 menit', function (): void {
    $provider = makeProvider();
    $jasa = makeService($provider);
    $user = makeUser();

    $pesanan = makeOrderRecord($user, $jasa, [
        'kadaluarsa_konfirmasi_pada' => now()->subMinute(),
    ]);

    app(AutoRejectUnconfirmedOrders::class)->handle(app(OrderService::class));

    expect($pesanan->fresh()->status)->toBe(OrderStatus::Dibatalkan);

    app(AutoRejectUnconfirmedOrders::class)->handle(app(OrderService::class));

    expect(StatusPesananLog::query()->where('pesanan_id', $pesanan->id)->where('status_baru', 'DIBATALKAN')->count())->toBe(1);
});

it('membatalkan otomatis pesanan yang tidak dibayar dalam 60 menit', function (): void {
    $provider = makeProvider();
    $jasa = makeService($provider);
    $user = makeUser();

    $pesanan = makeOrderRecord($user, $jasa, [
        'status' => OrderStatus::MenungguBayar,
        'diterima_pada' => now()->subHour(),
        'kadaluarsa_bayar_pada' => now()->subMinute(),
    ]);

    app(AutoCancelUnpaidOrders::class)->handle(app(OrderService::class));

    expect($pesanan->fresh()->status)->toBe(OrderStatus::Dibatalkan);
});

it('menggugurkan permintaan jasa yang kedaluwarsa', function (): void {
    $user = makeUser();
    $provider = makeProvider();

    $permintaan = PermintaanJasa::create([
        'user_id' => $user->id,
        'kategori_id' => Kategori::create(['nama' => 'Umum', 'urutan' => 1])->id,
        'judul' => 'Butuh bantuan jilid',
        'deskripsi' => 'Butuh jasa jilid untuk 20 dokumen minggu ini.',
        'tenggat' => now()->subHour(),
        'status' => RequestStatus::Terbuka,
    ]);

    $offer = Penawaran::create([
        'permintaan_id' => $permintaan->id,
        'penyedia_id' => $provider->id,
        'harga' => 20000,
        'durasi_menit' => 60,
        'status' => OfferStatus::Menunggu,
    ]);

    app(ExpireServiceRequests::class)->handle();

    expect($permintaan->fresh()->status)->toBe(RequestStatus::Kedaluwarsa)
        ->and($offer->fresh()->status)->toBe(OfferStatus::Gugur);
});

it('menutup otomatis pesanan 3x24 jam setelah selesai secara idempotent', function (): void {
    $provider = makeProvider();
    $jasa = makeService($provider);
    $user = makeUser();

    $pesanan = makeOrderRecord($user, $jasa, [
        'status' => OrderStatus::Selesai,
        'selesai_pada' => now()->subHours(73),
    ]);

    app(AutoCloseCompletedOrders::class)->handle(app(OrderStateMachine::class), app(EscrowService::class));

    expect($pesanan->fresh()->status)->toBe(OrderStatus::Ditutup);

    app(AutoCloseCompletedOrders::class)->handle(app(OrderStateMachine::class), app(EscrowService::class));

    expect(StatusPesananLog::query()->where('pesanan_id', $pesanan->id)->where('status_baru', 'DITUTUP')->count())->toBe(1);
});

it('menandai pengingat jadwal tanpa pengiriman ganda', function (): void {
    $provider = makeProvider();
    $jasa = makeService($provider);
    $user = makeUser();

    $pesanan = makeOrderRecord($user, $jasa, [
        'status' => OrderStatus::Diproses,
        'jadwal_mulai' => now()->addHours(1),
    ]);

    app(SendScheduleReminders::class)->handle();

    expect($pesanan->fresh()->reminder_h1_pada)->not->toBeNull()
        ->and($pesanan->fresh()->reminder_h2_pada)->not->toBeNull();
});
