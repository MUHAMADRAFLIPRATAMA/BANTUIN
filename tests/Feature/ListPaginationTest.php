<?php

declare(strict_types=1);

use App\Enums\AppealStatus;
use App\Enums\OfferStatus;
use App\Enums\RequestStatus;
use App\Enums\SanctionLevel;
use App\Models\Banding;
use App\Models\Favorit;
use App\Models\Penawaran;
use App\Models\PermintaanJasa;
use App\Models\Portofolio;
use App\Models\Sanksi;
use App\Models\TermsAcceptance;

it('memaginasikan favorit dan memvalidasi per_page', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $first = makeService($provider);
    $second = makeService($provider, ['judul' => 'Jasa favorit kedua']);

    foreach ([$first, $second] as $jasa) {
        Favorit::create(['user_id' => $user->id, 'jasa_id' => $jasa->id]);
    }

    $this->actingAs($user, 'sanctum');

    $this->getJson('/api/favorites?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson('/api/favorites?per_page=51')
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');
});

it('memaginasikan jasa dan portofolio penyedia', function (): void {
    $provider = makeProvider();
    makeService($provider);
    makeService($provider, ['judul' => 'Jasa penyedia kedua']);

    foreach ([0, 1] as $index) {
        Portofolio::create([
            'penyedia_id' => $provider->id,
            'judul' => 'Karya '.$index,
            'foto' => 'portfolio/'.$provider->public_id.'/karya-'.$index.'.jpg',
            'urutan' => $index,
        ]);
    }

    $this->actingAs($provider, 'sanctum');

    $this->getJson('/api/provider/services?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 2);

    $this->getJson('/api/provider/portfolio?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 2);

    $this->getJson('/api/provider/services?per_page=0')
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');
});

it('memaginasikan penawaran tanpa mengubah authorization', function (): void {
    $owner = makeUser();
    $providerA = makeProvider();
    $providerB = makeProvider();
    $jasa = makeService($providerA);
    $request = PermintaanJasa::create([
        'user_id' => $owner->id,
        'kategori_id' => $jasa->kategori_id,
        'judul' => 'Permintaan untuk paginasi',
        'deskripsi' => 'Deskripsi permintaan uji.',
        'tenggat' => now()->addDay(),
        'titik_temu_id' => $jasa->area()->firstOrFail()->titik_temu_id,
        'status' => RequestStatus::Terbuka,
    ]);

    foreach ([$providerA, $providerB] as $index => $provider) {
        Penawaran::create([
            'permintaan_id' => $request->id,
            'penyedia_id' => $provider->id,
            'harga' => 25000 + $index,
            'durasi_menit' => 60,
            'status' => OfferStatus::Menunggu,
        ]);
    }

    $this->actingAs($owner, 'sanctum');
    $this->getJson('/api/requests/'.$request->public_id.'/offers?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 2);

    $other = makeUser();
    $this->actingAs($other, 'sanctum');
    $this->getJson('/api/requests/'.$request->public_id.'/offers?per_page=1')
        ->assertForbidden();
});

it('memaginasikan riwayat persetujuan S&K', function (): void {
    $user = makeUser();
    $firstVersion = makeTermsVersion(['nomor_versi' => '1.0']);
    $secondVersion = makeTermsVersion(['nomor_versi' => '1.1']);

    foreach ([$firstVersion, $secondVersion] as $version) {
        TermsAcceptance::create([
            'user_id' => $user->id,
            'terms_version_id' => $version->id,
            'konteks' => 'registrasi',
            'diterima_pada' => now(),
        ]);
    }

    $this->actingAs($user, 'sanctum');

    $this->getJson('/api/terms/acceptances/mine?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 2);

    $this->getJson('/api/terms/acceptances/mine?per_page=tidak-angka')
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');
});

it('memaginasikan sanksi dan banding milik pengguna', function (): void {
    $user = makeUser();

    foreach ([0, 1] as $index) {
        $sanction = Sanksi::create([
            'user_id' => $user->id,
            'tingkat' => SanctionLevel::Peringatan,
            'mulai' => now(),
            'alasan' => 'Sanksi uji '.$index,
            'banding_status' => AppealStatus::Diajukan,
        ]);

        Banding::create([
            'sanksi_id' => $sanction->id,
            'user_id' => $user->id,
            'alasan' => 'Banding uji '.$index,
            'status' => AppealStatus::Diajukan->value,
            'diajukan_pada' => now(),
        ]);
    }

    $this->actingAs($user, 'sanctum');

    $this->getJson('/api/sanctions/mine?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 2);

    $this->getJson('/api/appeals/mine?per_page=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 2);
});

it('memaginasikan daftar kosong pada endpoint pembayaran dan permintaan', function (): void {
    $user = makeUser();
    $provider = makeProvider();

    $this->actingAs($user, 'sanctum');

    foreach (['/api/disputes?per_page=1', '/api/requests?per_page=1'] as $url) {
        $this->getJson($url)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.per_page', 1);
    }

    $this->actingAs($provider, 'sanctum');

    foreach (['/api/provider/payouts?per_page=1', '/api/provider/offers?per_page=1'] as $url) {
        $this->getJson($url)
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.per_page', 1);
    }

    $this->getJson('/api/provider/balance?per_page=1')
        ->assertOk()
        ->assertJsonCount(0, 'data.mutasi')
        ->assertJsonPath('meta.per_page', 1);
});
