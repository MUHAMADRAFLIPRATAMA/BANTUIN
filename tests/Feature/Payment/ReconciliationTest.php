<?php

declare(strict_types=1);

use App\Enums\PaymentStatus;
use App\Models\Rekonsiliasi;
use App\Models\TransaksiPembayaran;
use App\Services\Payment\ReconciliationService;
use App\Support\Time;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

it('menghasilkan selisih nol pada kondisi normal', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    makePaidOrder($user, $jasa);

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $tanggal = Time::nowWib()->toDateString();

    $response = $this->postJson('/api/admin/reconciliation/run', ['tanggal' => $tanggal]);

    $response->assertOk()
        ->assertJsonPath('data.selisih', 0)
        ->assertJsonPath('data.status', 'cocok');

    $rekonsiliasi = Rekonsiliasi::query()->firstOrFail();

    expect($rekonsiliasi->total_gateway)->toBe(25000)
        ->and($rekonsiliasi->total_internal)->toBe(25000);
});

it('idempoten saat dijalankan dua kali pada tanggal yang sama', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    makePaidOrder($user, $jasa);

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $tanggal = Time::nowWib()->toDateString();

    $this->postJson('/api/admin/reconciliation/run', ['tanggal' => $tanggal])->assertOk();
    $this->postJson('/api/admin/reconciliation/run', ['tanggal' => $tanggal])->assertOk();

    expect(Rekonsiliasi::query()->count())->toBe(1);
});

it('menandai selisih tiruan dan dapat diselesaikan admin', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    makePaidOrder($user, $jasa);

    $state = [
        'reference' => 'SBX-FAKE-001',
        'amount' => 50000,
        'status' => PaymentStatus::Berhasil->value,
        'paid_at' => now()->toIso8601String(),
        'mdr' => 350,
        'method' => 'qris',
        'expires_at' => now()->addHour()->toIso8601String(),
    ];

    Cache::put('sandbox:tx:SBX-FAKE-001', $state, now()->addDay());
    Cache::put('sandbox:transactions', array_values(array_unique([
        ...((array) Cache::get('sandbox:transactions', [])),
        'SBX-FAKE-001',
    ])), now()->addDay());

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $tanggal = Time::nowWib()->toDateString();

    $response = $this->postJson('/api/admin/reconciliation/run', ['tanggal' => $tanggal]);

    $response->assertOk()
        ->assertJsonPath('data.selisih', 50000)
        ->assertJsonPath('data.status', 'selisih')
        ->assertJsonPath('data.selisih_items.0.jenis', 'hanya_gateway');

    $id = $response->json('data.id');

    $this->postJson('/api/admin/reconciliation/'.$id.'/resolve', [
        'catatan' => 'Transaksi uji ditandai dan diselesaikan.',
    ])->assertOk()->assertJsonPath('data.status', 'selesai');
});

it('menolak rekonsiliasi oleh non-admin', function (): void {
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/admin/reconciliation/run', [
        'tanggal' => now()->toDateString(),
    ])->assertStatus(403);
});

it('mencatat transaksi internal pada tabel pembayaran', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    makePaidOrder($user, $jasa);

    expect(TransaksiPembayaran::query()->where('status', PaymentStatus::Berhasil->value)->count())->toBe(1);
});

it('menandai selisih per referensi meskipun total bersih nol', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    makePaidOrder($user, $jasa);

    $internal = TransaksiPembayaran::query()->firstOrFail();
    $internalOnly = $internal->replicate();
    $internalOnly->forceFill([
        'public_id' => null,
        'referensi_gateway' => 'INTERNAL-ONLY-OFFSET',
        'idempotency_key' => 'internal-only-offset',
        'nominal' => 10,
    ])->save();

    $reference = 'SBX-FAKE-OFFSET';
    Cache::put('sandbox:tx:'.$reference, [
        'reference' => $reference,
        'amount' => 10,
        'status' => PaymentStatus::Berhasil->value,
        'paid_at' => now()->toIso8601String(),
        'mdr' => 0,
        'method' => 'qris',
        'expires_at' => now()->addHour()->toIso8601String(),
    ], now()->addDay());
    Cache::put('sandbox:transactions', array_values(array_unique([
        ...((array) Cache::get('sandbox:transactions', [])),
        $reference,
    ])), now()->addDay());

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $response = $this->postJson('/api/admin/reconciliation/run', [
        'tanggal' => Time::nowWib()->toDateString(),
    ]);

    $response->assertOk()
        ->assertJsonPath('data.selisih', 0)
        ->assertJsonPath('data.status', 'selisih');

    expect($response->json('data.selisih_items'))->toHaveCount(2);
});

it('memakai hari WIB untuk gateway dan rentang UTC yang benar untuk transaksi internal', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    makePaidOrder($user, $jasa);

    $transaction = TransaksiPembayaran::query()->firstOrFail();
    $paidAt = CarbonImmutable::parse('2026-12-22 17:30:00', 'UTC');
    $transaction->forceFill(['dibayar_pada' => $paidAt])->save();

    $reference = $transaction->referensi_gateway;
    $state = Cache::get('sandbox:tx:'.$reference);
    $state['paid_at'] = $paidAt->toIso8601String();
    Cache::put('sandbox:tx:'.$reference, $state, now()->addDay());

    $result = app(ReconciliationService::class)->run(
        CarbonImmutable::parse('2026-12-23 00:00:00', 'UTC'),
        'sandbox',
    );

    expect($result->status->value)->toBe('cocok')
        ->and($result->total_gateway)->toBe(25000)
        ->and($result->total_internal)->toBe(25000);
});

it('menolak rerun rekonsiliasi yang sudah diselesaikan', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    makePaidOrder($user, $jasa);

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');
    $tanggal = Time::nowWib()->toDateString();

    $first = $this->postJson('/api/admin/reconciliation/run', ['tanggal' => $tanggal])
        ->assertOk();
    $id = $first->json('data.id');

    $this->postJson('/api/admin/reconciliation/'.$id.'/resolve', [
        'catatan' => 'Sudah ditinjau admin.',
    ])->assertOk();

    $this->postJson('/api/admin/reconciliation/run', ['tanggal' => $tanggal])
        ->assertStatus(409)
        ->assertJsonPath('code', 'RECONCILIATION_RESOLVED');

    $record = Rekonsiliasi::query()->where('public_id', $id)->firstOrFail();

    expect($record->status->value)->toBe('selesai')
        ->and($record->catatan)->toBe('Sudah ditinjau admin.')
        ->and($record->diselesaikan_oleh)->toBe($admin->id);
});
