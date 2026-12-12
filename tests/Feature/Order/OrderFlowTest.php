<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Models\JadwalJasa;
use App\Models\PenyediaProfil;
use App\Models\Pesanan;
use App\Models\TitikTemu;
use App\Models\ZonaLayanan;
use App\Services\Orders\OrderStateMachine;
use App\Support\Time;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('membuat pesanan dari jasa dan menghitung total', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/orders', orderPayload($jasa));

    $response->assertCreated()
        ->assertJsonPath('data.status', 'MENUNGGU_KONFIRMASI')
        ->assertJsonPath('data.total', 25000)
        ->assertJsonPath('data.peran_saya', 'user');

    $kode = (string) $response->json('data.kode');

    expect(strlen($kode))->toBe(6)
        ->and(Pesanan::query()->firstOrFail()->kode)->toBe($kode);
});

it('menjalankan alur pesanan sampai ditutup dengan linimasa lengkap', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders', orderPayload($jasa))->json('data.id');

    $this->actingAs($provider, 'sanctum');
    $this->postJson('/api/provider/orders/'.$id.'/accept')
        ->assertOk()
        ->assertJsonPath('data.status', 'MENUNGGU_BAYAR');

    app(OrderStateMachine::class)->transition(
        Pesanan::query()->firstOrFail(),
        OrderStatus::Diproses,
        null,
        'sistem',
        'Pembayaran berhasil (simulasi).',
    );

    $this->postJson('/api/provider/orders/'.$id.'/start')
        ->assertOk()
        ->assertJsonPath('data.status', 'DIKERJAKAN');

    $this->postJson('/api/provider/orders/'.$id.'/finish', [
        'foto' => UploadedFile::fake()->image('bukti.jpg'),
    ])->assertOk()->assertJsonPath('data.status', 'SELESAI');

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/orders/'.$id.'/confirm')
        ->assertOk()
        ->assertJsonPath('data.status', 'DITUTUP');

    $pesanan = Pesanan::query()->firstOrFail();
    $statuses = $pesanan->log()->pluck('status_baru')->all();

    expect($statuses)->toBe([
        'MENUNGGU_KONFIRMASI',
        'MENUNGGU_BAYAR',
        'DIPROSES',
        'DIKERJAKAN',
        'SELESAI',
        'DITUTUP',
    ]);
});

it('menolak perpindahan status yang tidak sah', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders', orderPayload($jasa))->json('data.id');

    $this->actingAs($provider, 'sanctum');
    $this->postJson('/api/provider/orders/'.$id.'/accept')->assertOk();

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/orders/'.$id.'/confirm')
        ->assertStatus(422)
        ->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
});

it('menolak pesanan atas jasa sendiri', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    acceptTerms($provider);
    $jasa = makeService($provider);

    $this->actingAs($provider, 'sanctum');

    $this->postJson('/api/orders', orderPayload($jasa))
        ->assertStatus(403)
        ->assertJsonPath('code', 'SELF_ORDER_FORBIDDEN');
});

it('menolak pesanan untuk jasa penyedia yang belum terverifikasi', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    PenyediaProfil::query()->where('user_id', $provider->id)->update(['status_verifikasi' => 'belum']);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders', orderPayload($jasa))
        ->assertStatus(422)
        ->assertJsonPath('code', 'SERVICE_UNAVAILABLE');
});

it('menolak titik temu di luar area layanan', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $zonaLain = ZonaLayanan::create([
        'nama' => 'Zona Lain',
        'pusat_lat' => -6.5,
        'pusat_lng' => 107.5,
        'radius_m' => 3000,
        'aktif' => true,
    ]);

    $titikLain = TitikTemu::create([
        'zona_id' => $zonaLain->id,
        'nama' => 'Titik Jauh',
        'lat' => -6.5,
        'lng' => 107.5,
        'aktif' => true,
    ]);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders', orderPayload($jasa, [
        'titik_temu_id' => $titikLain->public_id,
    ]))->assertStatus(422)
        ->assertJsonPath('code', 'OUTSIDE_SERVICE_AREA');
});

it('menolak pesanan di luar jam ketersediaan', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $schedule = Time::nowWib()->addDay()->setTime(20, 0);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders', orderPayload($jasa, [
        'jadwal_mulai' => $schedule->toIso8601String(),
    ]))->assertStatus(422)
        ->assertJsonPath('code', 'SCHEDULE_UNAVAILABLE');
});

it('menolak pesanan ketika kuota harian penuh', function (): void {
    Storage::fake('local');
    $userA = makeUser();
    $userB = makeUser();
    acceptTerms($userA);
    acceptTerms($userB);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $targetDay = Time::nowWib()->addDay()->dayOfWeekIso;
    JadwalJasa::query()->where('jasa_id', $jasa->id)->where('hari', $targetDay)->update(['kuota' => 1]);

    $this->actingAs($userA, 'sanctum');
    $this->postJson('/api/orders', orderPayload($jasa))->assertCreated();

    $this->actingAs($userB, 'sanctum');
    $this->postJson('/api/orders', orderPayload($jasa))
        ->assertStatus(422)
        ->assertJsonPath('code', 'QUOTA_FULL');
});

it('memblokir pembuatan pesanan baru saat lebih dari dua pesanan belum dibayar', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    foreach (range(1, 3) as $i) {
        Pesanan::create([
            'kode' => 'ABC00'.$i,
            'user_id' => $user->id,
            'penyedia_id' => $provider->id,
            'jasa_id' => $jasa->id,
            'kategori_id' => $jasa->kategori_id,
            'titik_temu_id' => $jasa->area()->first()->titik_temu_id,
            'jadwal_mulai' => now()->addDay(),
            'harga_jasa' => 25000,
            'total' => 25000,
            'status' => OrderStatus::MenungguBayar,
        ]);
    }

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders', orderPayload($jasa))
        ->assertStatus(422)
        ->assertJsonPath('code', 'TOO_MANY_UNPAID_ORDERS');
});

it('membatalkan pesanan sebelum pembayaran', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders', orderPayload($jasa))->json('data.id');

    $this->postJson('/api/orders/'.$id.'/cancel', [
        'alasan' => 'Rencana berubah, mohon dibatalkan.',
    ])->assertOk()->assertJsonPath('data.status', 'DIBATALKAN');

    expect(Pesanan::query()->firstOrFail()->refund_diminta)->toBe(0);
});

it('menolak pesanan dengan alasan wajib', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders', orderPayload($jasa))->json('data.id');

    $this->actingAs($provider, 'sanctum');
    $this->postJson('/api/provider/orders/'.$id.'/reject', [])
        ->assertStatus(422);

    $this->postJson('/api/provider/orders/'.$id.'/reject', [
        'alasan' => 'Jadwal bertabrakan dengan pekerjaan lain.',
    ])->assertOk()->assertJsonPath('data.status', 'DIBATALKAN');
});

it('menolak pengguna lain melihat atau membatalkan pesanan', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $other = makeUser();
    acceptTerms($other);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders', orderPayload($jasa))->json('data.id');

    $this->actingAs($other, 'sanctum');
    $this->getJson('/api/orders/'.$id)->assertStatus(403);
    $this->postJson('/api/orders/'.$id.'/cancel', ['alasan' => 'Percobaan membatalkan pesanan orang lain.'])
        ->assertStatus(403);
});

it('menolak penyedia menerima pesanan yang bukan miliknya', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $owner = makeProvider();
    $otherProvider = makeProvider();
    $jasa = makeService($owner);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders', orderPayload($jasa))->json('data.id');

    $this->actingAs($otherProvider, 'sanctum');
    $this->postJson('/api/provider/orders/'.$id.'/accept')
        ->assertStatus(403);
});

it('mewajibkan foto bukti saat menandai selesai', function (): void {
    Storage::fake('local');
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders', orderPayload($jasa))->json('data.id');

    $this->actingAs($provider, 'sanctum');
    $this->postJson('/api/provider/orders/'.$id.'/accept')->assertOk();

    app(OrderStateMachine::class)->transition(
        Pesanan::query()->firstOrFail(),
        OrderStatus::Diproses,
        null,
        'sistem',
        'Pembayaran berhasil (simulasi).',
    );

    $this->postJson('/api/provider/orders/'.$id.'/start')->assertOk();

    $this->postJson('/api/provider/orders/'.$id.'/finish', [])->assertStatus(422);
});
