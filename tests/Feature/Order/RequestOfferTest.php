<?php

declare(strict_types=1);

use App\Enums\OfferStatus;
use App\Enums\RequestStatus;
use App\Models\Kategori;
use App\Models\LayananTerlarang;
use App\Models\Penawaran;
use App\Models\PenyediaProfil;
use App\Models\PermintaanJasa;
use App\Models\Pesanan;

function requestPayload(Kategori $kategori, ?string $titikId = null, array $overrides = []): array
{
    return array_merge([
        'judul' => 'Butuh jasa jilid cepat',
        'deskripsi' => 'Saya butuh jasa jilid untuk 20 dokumen sebelum akhir minggu ini.',
        'kategori_id' => $kategori->public_id,
        'anggaran' => 50000,
        'tenggat' => now()->addDays(2)->toIso8601String(),
        'titik_temu_id' => $titikId,
        'lokasi' => 'Kampus',
    ], $overrides);
}

it('membuat permintaan jasa dan menampilkannya ke penyedia terkait', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);

    $kategori = $jasa->kategori;
    $titik = $jasa->area()->firstOrFail()->titikTemu;

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/requests', requestPayload($kategori, $titik->public_id))
        ->assertCreated()
        ->assertJsonPath('data.status', 'terbuka');

    $this->actingAs($provider, 'sanctum');
    $this->getJson('/api/provider/requests')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('menolak permintaan dengan kata kunci layanan terlarang', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $kategori = Kategori::create(['nama' => 'Akademik', 'urutan' => 1]);

    LayananTerlarang::create([
        'kategori' => 'Jasa akademik tidak sah',
        'kata_kunci' => 'joki skripsi',
    ]);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/requests', requestPayload($kategori, null, [
        'judul' => 'Jasa Joki Skripsi Murah',
    ]))->assertStatus(422)->assertJsonPath('code', 'FORBIDDEN_SERVICE');

    expect(PermintaanJasa::query()->count())->toBe(0);
});

it('mengirim penawaran satu kali per penyedia', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);
    $kategori = $jasa->kategori;
    $titik = $jasa->area()->firstOrFail()->titikTemu;

    $this->actingAs($user, 'sanctum');
    $permintaanId = $this->postJson('/api/requests', requestPayload($kategori, $titik->public_id))->json('data.id');

    $this->actingAs($provider, 'sanctum');

    $this->postJson('/api/provider/requests/'.$permintaanId.'/offers', [
        'harga' => 40000,
        'durasi_menit' => 120,
        'catatan' => 'Bisa dikerjakan hari ini.',
    ])->assertCreated()->assertJsonPath('data.status', 'menunggu');

    $this->postJson('/api/provider/requests/'.$permintaanId.'/offers', [
        'harga' => 38000,
        'durasi_menit' => 90,
    ])->assertStatus(409)->assertJsonPath('code', 'OFFER_ALREADY_SUBMITTED');
});

it('membatasi maksimal sepuluh penawaran per permintaan', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $firstProvider = makeProvider();
    $jasa = makeService($firstProvider);
    $kategori = $jasa->kategori;
    $titik = $jasa->area()->firstOrFail()->titikTemu;

    $this->actingAs($user, 'sanctum');
    $permintaanId = $this->postJson('/api/requests', requestPayload($kategori, $titik->public_id))->json('data.id');

    $permintaan = PermintaanJasa::query()->where('public_id', $permintaanId)->firstOrFail();

    foreach (range(1, 10) as $i) {
        Penawaran::create([
            'permintaan_id' => $permintaan->id,
            'penyedia_id' => makeProvider()->id,
            'harga' => 30000 + $i,
            'durasi_menit' => 60,
            'status' => OfferStatus::Menunggu,
        ]);
    }

    $lateProvider = makeProvider();
    verifyProvider($lateProvider);

    $this->actingAs($lateProvider, 'sanctum');
    $this->postJson('/api/provider/requests/'.$permintaanId.'/offers', [
        'harga' => 25000,
        'durasi_menit' => 60,
    ])->assertStatus(422)->assertJsonPath('code', 'OFFER_LIMIT_REACHED');
});

it('menerima penawaran membuat pesanan dan menutup permintaan', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $providerA = makeProvider();
    $providerB = makeProvider();
    verifyProvider($providerB);
    $jasa = makeService($providerA);
    $kategori = $jasa->kategori;
    $titik = $jasa->area()->firstOrFail()->titikTemu;

    $this->actingAs($user, 'sanctum');
    $permintaanId = $this->postJson('/api/requests', requestPayload($kategori, $titik->public_id))->json('data.id');

    $this->actingAs($providerA, 'sanctum');
    $offerA = $this->postJson('/api/provider/requests/'.$permintaanId.'/offers', [
        'harga' => 40000,
        'durasi_menit' => 120,
    ])->json('data.id');

    $this->actingAs($providerB, 'sanctum');
    $this->postJson('/api/provider/requests/'.$permintaanId.'/offers', [
        'harga' => 45000,
        'durasi_menit' => 90,
    ])->assertCreated();

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/requests/'.$permintaanId.'/offers/'.$offerA.'/accept', [
        'jadwal_mulai' => now()->addDay()->toIso8601String(),
    ])->assertCreated()
        ->assertJsonPath('data.total', 40000);

    $permintaan = PermintaanJasa::query()->firstOrFail();

    expect($permintaan->status)->toBe(RequestStatus::Selesai)
        ->and(Penawaran::query()->where('status', OfferStatus::Diterima->value)->count())->toBe(1)
        ->and(Penawaran::query()->where('status', OfferStatus::Gugur->value)->count())->toBe(1)
        ->and(Pesanan::query()->count())->toBe(1);
});

it('menutup permintaan tanpa memilih penyedia', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $provider = makeProvider();
    $jasa = makeService($provider);
    $kategori = $jasa->kategori;
    $titik = $jasa->area()->firstOrFail()->titikTemu;

    $this->actingAs($user, 'sanctum');
    $permintaanId = $this->postJson('/api/requests', requestPayload($kategori, $titik->public_id))->json('data.id');

    $this->actingAs($provider, 'sanctum');
    $this->postJson('/api/provider/requests/'.$permintaanId.'/offers', [
        'harga' => 40000,
        'durasi_menit' => 120,
    ])->assertCreated();

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/requests/'.$permintaanId.'/close', ['alasan' => 'Sudah menemukan penyedia lain.'])
        ->assertOk();

    expect(PermintaanJasa::query()->firstOrFail()->status)->toBe(RequestStatus::Ditutup)
        ->and(Penawaran::query()->firstOrFail()->status)->toBe(OfferStatus::Gugur);
});

it('menolak penyedia belum terverifikasi melihat atau menawar permintaan', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $verified = makeProvider();
    $jasa = makeService($verified);
    $kategori = $jasa->kategori;
    $titik = $jasa->area()->firstOrFail()->titikTemu;

    $this->actingAs($user, 'sanctum');
    $permintaanId = $this->postJson('/api/requests', requestPayload($kategori, $titik->public_id))->json('data.id');

    $unverified = makeProvider();
    PenyediaProfil::query()->where('user_id', $unverified->id)->update(['status_verifikasi' => 'belum']);

    $this->actingAs($unverified, 'sanctum');
    $this->getJson('/api/provider/requests')->assertStatus(403);
    $this->postJson('/api/provider/requests/'.$permintaanId.'/offers', [
        'harga' => 30000,
        'durasi_menit' => 60,
    ])->assertStatus(403);
});

it('menolak pengguna lain melihat permintaan atau penawarannya', function (): void {
    $user = makeUser();
    acceptTerms($user);
    $other = makeUser();
    acceptTerms($other);
    $provider = makeProvider();
    $jasa = makeService($provider);
    $kategori = $jasa->kategori;
    $titik = $jasa->area()->firstOrFail()->titikTemu;

    $this->actingAs($user, 'sanctum');
    $permintaanId = $this->postJson('/api/requests', requestPayload($kategori, $titik->public_id))->json('data.id');

    $this->actingAs($other, 'sanctum');
    $this->getJson('/api/requests/'.$permintaanId)->assertStatus(403);
    $this->getJson('/api/requests/'.$permintaanId.'/offers')->assertStatus(403);
});
