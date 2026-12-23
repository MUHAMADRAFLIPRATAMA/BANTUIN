<?php

declare(strict_types=1);

use App\Models\Pesanan;
use App\Services\ReliabilityService;
use Carbon\CarbonImmutable;

it('menerapkan perubahan jadwal setelah kedua pihak setuju', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $jadwalBaru = now()->addDays(3)->toIso8601String();

    $this->actingAs($user, 'sanctum');

    $id = $this->postJson('/api/orders/'.$pesanan->public_id.'/reschedule', [
        'jadwal_baru' => $jadwalBaru,
        'alasan' => 'Ada acara keluarga pada jadwal sebelumnya.',
    ])->assertCreated()->assertJsonPath('data.status', 'menunggu')->json('data.id');

    $this->actingAs($provider, 'sanctum');

    $this->postJson('/api/orders/'.$pesanan->public_id.'/reschedule/'.$id.'/approve')
        ->assertOk()
        ->assertJsonPath('data.status', 'disetujui');

    expect(Pesanan::query()->firstOrFail()->jadwal_mulai->toIso8601String())->toBe(
        CarbonImmutable::parse($jadwalBaru)->toIso8601String(),
    );
});

it('menyertakan riwayat dan relasi pendukung pada detail pesanan', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');
    $rescheduleId = $this->postJson('/api/orders/'.$pesanan->public_id.'/reschedule', [
        'jadwal_baru' => now()->addDays(2)->toIso8601String(),
        'alasan' => 'Perlu menyesuaikan jadwal pengerjaan.',
    ])->assertCreated()->json('data.id');

    $response = $this->getJson('/api/orders/'.$pesanan->public_id)->assertOk();

    expect($response->json('data.perubahan_jadwals.0.id'))->toBe($rescheduleId)
        ->and($response->json('data.perubahan_jadwals.0.pengaju_id'))->toBe($user->public_id)
        ->and($response->json('data'))->toHaveKeys(['ulasan', 'sengketa'])
        ->and($response->json('data.ulasan'))->toBeNull()
        ->and($response->json('data.sengketa'))->toBeNull();
});

it('menolak pengajuan perubahan jadwal ganda', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders/'.$pesanan->public_id.'/reschedule', [
        'jadwal_baru' => now()->addDays(2)->toIso8601String(),
        'alasan' => 'Permintaan pertama.',
    ])->assertCreated();

    $this->postJson('/api/orders/'.$pesanan->public_id.'/reschedule', [
        'jadwal_baru' => now()->addDays(4)->toIso8601String(),
        'alasan' => 'Permintaan kedua.',
    ])->assertStatus(409);
});

it('menolak pengguna lain menyetujui perubahan jadwal', function (): void {
    $user = makeUser();
    $other = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');
    $id = $this->postJson('/api/orders/'.$pesanan->public_id.'/reschedule', [
        'jadwal_baru' => now()->addDays(2)->toIso8601String(),
        'alasan' => 'Perlu perubahan jadwal.',
    ])->json('data.id');

    $this->actingAs($other, 'sanctum');
    $this->postJson('/api/orders/'.$pesanan->public_id.'/reschedule/'.$id.'/approve')->assertStatus(403);
});

it('menghitung skor keandalan penyedia', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    completePaidOrder($user, $provider, $jasa);

    $profile = app(ReliabilityService::class)->recompute($provider);

    expect($profile->jumlah_selesai)->toBe(1)
        ->and($profile->skor_keandalan)->toBe(100);
});
