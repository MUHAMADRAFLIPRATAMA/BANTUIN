<?php

declare(strict_types=1);

use App\Enums\ServiceStatus;
use App\Models\Jasa;
use App\Models\PenyediaProfil;
use App\Models\TitikTemu;
use App\Services\FileStorageService;

it('menampilkan hanya jasa aktif dari penyedia terverifikasi', function (): void {
    $provider = makeProvider();
    makeService($provider, ['judul' => 'Jilid Cepat']);

    $draft = makeService($provider, ['judul' => 'Draf Tersembunyi', 'status' => ServiceStatus::Draf]);

    $unverified = makeProvider();
    makeService($unverified, ['judul' => 'Belum Verifikasi']);
    PenyediaProfil::query()->where('user_id', $unverified->id)->update(['status_verifikasi' => 'belum']);

    $response = $this->getJson('/api/services')->assertOk();

    $titles = array_column($response->json('data'), 'judul');

    expect($titles)->toContain('Jilid Cepat')
        ->and($titles)->not->toContain('Draf Tersembunyi')
        ->and($titles)->not->toContain('Belum Verifikasi')
        ->and($draft->exists)->toBeTrue();
});

it('menyembunyikan jasa saat penyedia mode libur', function (): void {
    $provider = makeProvider();
    makeService($provider, ['judul' => 'Jasa Libur']);

    PenyediaProfil::query()->where('user_id', $provider->id)->update(['mode_libur' => true]);

    $titles = array_column($this->getJson('/api/services')->json('data'), 'judul');

    expect($titles)->not->toContain('Jasa Libur');
});

it('mencari berdasarkan kata kunci dan kategori', function (): void {
    $provider = makeProvider();
    makeService($provider, ['judul' => 'Desain Poster Seminar']);

    $this->getJson('/api/services?q=poster')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/services?q=tidakada')->assertOk()->assertJsonCount(0, 'data');
});

it('menyaring berdasarkan harga dan mengurutkan termurah', function (): void {
    $provider = makeProvider();
    makeService($provider, ['judul' => 'Mahal', 'harga' => 90000]);
    makeService($provider, ['judul' => 'Murah', 'harga' => 15000]);

    $response = $this->getJson('/api/services?harga_max=50000&sort=harga_asc')->assertOk();

    expect($response->json('data.0.judul'))->toBe('Murah');

    $this->getJson('/api/services?harga_min=50000')->assertOk()->assertJsonCount(1, 'data');
});

it('menyaring berdasarkan jarak titik temu', function (): void {
    $provider = makeProvider();
    makeService($provider);

    $point = TitikTemu::query()->firstOrFail();

    $this->getJson('/api/services?lat='.$point->lat.'&lng='.$point->lng.'&jarak_max=1')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/services?lat=-6.30&lng=107.00&jarak_max=1')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('menampilkan detail jasa dan menambah jumlah dilihat', function (): void {
    $provider = makeProvider();
    $jasa = makeService($provider);

    $before = (int) $jasa->dilihat;

    $response = $this->getJson('/api/services/'.$jasa->public_id)->assertOk();

    expect($response->json('data.opsi'))->toHaveCount(0)
        ->and((int) $jasa->fresh()->dilihat)->toBe($before + 1)
        ->and($response->json('data.kategori.nama'))->not->toBeNull();
});

it('mengembalikan ketersediaan pada tanggal tertentu', function (): void {
    $provider = makeProvider();
    $jasa = makeService($provider);

    $response = $this->getJson('/api/services/'.$jasa->public_id.'/availability?tanggal='.now()->toDateString())
        ->assertOk();

    expect($response->json('data'))->toHaveCount(1);
});

it('memberi saran kata kunci', function (): void {
    $provider = makeProvider();
    makeService($provider, ['judul' => 'Jilid Cepat']);

    $this->getJson('/api/services/suggestions?q=jilid')
        ->assertOk()
        ->assertJsonPath('data.0', 'Jilid Cepat');
});

it('menampilkan profil publik penyedia tanpa email', function (): void {
    $provider = makeProvider();
    makeService($provider);

    $response = $this->getJson('/api/providers/'.$provider->public_id)->assertOk();

    expect($response->json('data'))->not->toHaveKey('email')
        ->and($response->json('data.jasa'))->toHaveCount(1);
});

it('tidak rentan injeksi SQL pada pencarian', function (): void {
    $provider = makeProvider();
    makeService($provider);

    $this->getJson('/api/services?q='.urlencode("'; drop table jasa;--"))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    expect(Jasa::query()->count())->toBe(1);
});

it('tidak menampilkan jasa yang belum aktif pada detail', function (): void {
    $provider = makeProvider();
    $jasa = makeService($provider, ['status' => ServiceStatus::Draf]);

    $this->getJson('/api/services/'.$jasa->public_id)->assertStatus(404);
});

it('menyertakan foto utama dan galeri pada list dan detail jasa', function (): void {
    // Signed URL bergantung pada driver storage produksi; stub agar deterministik di test.
    $this->app->instance(FileStorageService::class, new class
    {
        public function signedUrl(?string $path, ?int $ttlMinutes = null): ?string
        {
            return $path === null || $path === '' ? null : 'https://example.test/'.$path;
        }
    });

    $provider = makeProvider();
    $jasa = makeService($provider);
    $expectedUrl = 'https://example.test/services/'.$jasa->public_id.'/foto.jpg';

    $list = $this->getJson('/api/v1/services')->assertOk();

    expect($list->json('data.0.foto_utama'))->toBe($expectedUrl)
        ->and($list->json('data.0.foto_urls'))->toBe([$expectedUrl])
        ->and($list->json('data.0.fotos.0.url'))->toBe($expectedUrl)
        ->and($list->json('data.0.penyedia.nama'))->not->toBeNull()
        ->and($list->json('data.0.kategori.nama'))->not->toBeNull();

    $detail = $this->getJson('/api/v1/services/'.$jasa->public_id)->assertOk();

    expect($detail->json('data.foto_utama'))->toBe($expectedUrl)
        ->and($detail->json('data.fotos'))->toHaveCount(1)
        ->and($detail->json('data.fotos.0.url'))->toBe($expectedUrl);
});
