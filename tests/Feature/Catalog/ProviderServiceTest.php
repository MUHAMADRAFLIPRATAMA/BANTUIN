<?php

declare(strict_types=1);

use App\Enums\ServiceStatus;
use App\Models\Jasa;
use App\Models\Kategori;
use App\Models\LayananTerlarang;
use App\Models\PenyediaProfil;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('membuat jasa sebagai draf yang belum tayang', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    $kategori = Kategori::create(['nama' => 'Jilid & Cetak', 'urutan' => 1]);

    $this->actingAs($provider, 'sanctum');

    $response = $this->postJson('/api/provider/services', servicePayload($kategori, [
        'foto' => [UploadedFile::fake()->image('jasa.jpg', 800, 600)],
    ]));

    $response->assertCreated()
        ->assertJsonPath('data.status', 'draf');

    $jasa = Jasa::query()->firstOrFail();

    expect($jasa->penyedia_id)->toBe($provider->id)
        ->and($jasa->opsi()->count())->toBe(1)
        ->and($jasa->jadwal()->count())->toBe(1)
        ->and($jasa->foto()->count())->toBe(1);

    $this->getJson('/api/services')->assertOk()->assertJsonCount(0, 'data');
});

it('mempertahankan area saat update parsial dan mengembalikan ID area pada create', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    $reference = makeService($provider);
    $area = $reference->area()->with(['zona', 'titikTemu'])->firstOrFail();
    $kategori = Kategori::query()->firstOrFail();

    $this->actingAs($provider, 'sanctum');
    $response = $this->postJson('/api/provider/services', servicePayload($kategori, [
        'zona_ids' => [$area->zona->public_id],
        'titik_temu_ids' => [$area->titikTemu->public_id],
    ]));

    $response->assertCreated()
        ->assertJsonPath('data.zona_ids.0', $area->zona->public_id)
        ->assertJsonPath('data.titik_temu_ids.0', $area->titikTemu->public_id);
    $id = $response->json('data.id');

    $this->patchJson('/api/provider/services/'.$id, ['judul' => 'Judul Jasa Baru'])
        ->assertOk()
        ->assertJsonPath('data.zona_ids.0', $area->zona->public_id)
        ->assertJsonPath('data.titik_temu_ids.0', $area->titikTemu->public_id);
});

it('menolak publikasi sebelum penyedia terverifikasi', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    PenyediaProfil::query()->where('user_id', $provider->id)->update(['status_verifikasi' => 'belum']);
    $kategori = Kategori::create(['nama' => 'Desain', 'urutan' => 1]);

    $this->actingAs($provider, 'sanctum');

    $id = $this->postJson('/api/provider/services', servicePayload($kategori, [
        'foto' => [UploadedFile::fake()->image('jasa.jpg')],
    ]))->json('data.id');

    $this->postJson('/api/provider/services/'.$id.'/publish', [
        'pernyataan_bukan_terlarang' => true,
        'pernyataan_keahlian' => true,
        'pernyataan_bersedia_diverifikasi' => true,
    ])->assertStatus(403)
        ->assertJsonPath('code', 'PROVIDER_NOT_VERIFIED');
});

it('menolak publikasi tanpa foto atau jadwal', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    verifyProvider($provider);
    $kategori = Kategori::create(['nama' => 'Desain', 'urutan' => 1]);

    $this->actingAs($provider, 'sanctum');

    $id = $this->postJson('/api/provider/services', servicePayload($kategori, ['jadwal' => []]))->json('data.id');

    $this->postJson('/api/provider/services/'.$id.'/publish', [
        'pernyataan_bukan_terlarang' => true,
        'pernyataan_keahlian' => true,
        'pernyataan_bersedia_diverifikasi' => true,
    ])->assertStatus(422);
});

it('menerbitkan jasa setelah verifikasi, foto, jadwal, dan pernyataan', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    verifyProvider($provider);
    $kategori = Kategori::create(['nama' => 'Desain', 'urutan' => 1]);

    $this->actingAs($provider, 'sanctum');

    $id = $this->postJson('/api/provider/services', servicePayload($kategori, [
        'foto' => [UploadedFile::fake()->image('jasa.jpg')],
    ]))->json('data.id');

    $this->postJson('/api/provider/services/'.$id.'/publish', [
        'pernyataan_bukan_terlarang' => true,
        'pernyataan_keahlian' => true,
        'pernyataan_bersedia_diverifikasi' => true,
    ])->assertOk()->assertJsonPath('data.status', 'aktif');

    $this->getJson('/api/services')->assertOk()->assertJsonCount(1, 'data');
});

it('menolak jasa yang memuat kata kunci layanan terlarang', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    verifyProvider($provider);
    $kategori = Kategori::create(['nama' => 'Akademik', 'urutan' => 1]);

    LayananTerlarang::create([
        'kategori' => 'Jasa akademik tidak sah',
        'kata_kunci' => 'joki, jasa skripsi',
    ]);

    $this->actingAs($provider, 'sanctum');

    $this->postJson('/api/provider/services', servicePayload($kategori, [
        'judul' => 'Jasa Skripsi Kilat',
        'deskripsi' => 'Kami mengerjakan skripsi dan tugas akhir dengan cepat.',
    ]))->assertStatus(422)
        ->assertJsonPath('code', 'FORBIDDEN_SERVICE');

    expect(Jasa::query()->count())->toBe(0);
});

it('membatasi jumlah foto jasa maksimal lima', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    verifyProvider($provider);
    $kategori = Kategori::create(['nama' => 'Desain', 'urutan' => 1]);

    $this->actingAs($provider, 'sanctum');

    $id = $this->postJson('/api/provider/services', servicePayload($kategori))->json('data.id');

    $this->postJson('/api/provider/services/'.$id.'/photos', [
        'foto' => array_map(
            static fn (int $i): UploadedFile => UploadedFile::fake()->image('f'.$i.'.jpg'),
            range(1, 5),
        ),
    ])->assertOk();

    $this->postJson('/api/provider/services/'.$id.'/photos', [
        'foto' => [UploadedFile::fake()->image('keenam.jpg')],
    ])->assertStatus(422)
        ->assertJsonPath('code', 'PHOTO_LIMIT_EXCEEDED');
});

it('mengarsipkan jasa tanpa menghapus riwayat', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($provider, 'sanctum');
    $this->deleteJson('/api/provider/services/'.$jasa->public_id)->assertOk();

    expect($jasa->fresh()->status)->toBe(ServiceStatus::Diarsipkan);
    $this->getJson('/api/services')->assertOk()->assertJsonCount(0, 'data');
});

it('menolak penyedia lain mengubah jasa orang lain', function (): void {
    Storage::fake('local');
    $owner = makeProvider();
    $intruder = makeProvider();
    $jasa = makeService($owner);
    $kategori = Kategori::query()->firstOrFail();

    $this->actingAs($intruder, 'sanctum');

    $this->patchJson('/api/provider/services/'.$jasa->public_id, [
        'judul' => 'Jasa Diambil Alih',
    ])->assertStatus(403);

    $this->postJson('/api/provider/services/'.$jasa->public_id.'/publish', [
        'pernyataan_bukan_terlarang' => true,
        'pernyataan_keahlian' => true,
        'pernyataan_bersedia_diverifikasi' => true,
    ])->assertStatus(403);
});

it('mengatur mode libur penyedia', function (): void {
    $provider = makeProvider();
    $this->actingAs($provider, 'sanctum');

    $this->postJson('/api/provider/availability', ['mode_libur' => true])
        ->assertOk()
        ->assertJsonPath('data.mode_libur', true);

    expect($provider->fresh()->penyediaProfil->mode_libur)->toBeTrue();
});

it('membatasi portofolio maksimal dua belas item', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    verifyProvider($provider);
    $this->actingAs($provider, 'sanctum');

    for ($i = 0; $i < 12; $i++) {
        $this->postJson('/api/provider/portfolio', [
            'judul' => 'Karya '.$i,
            'foto' => UploadedFile::fake()->image('k'.$i.'.jpg'),
        ])->assertCreated();
    }

    $this->postJson('/api/provider/portfolio', [
        'judul' => 'Karya ke-13',
        'foto' => UploadedFile::fake()->image('k13.jpg'),
    ])->assertStatus(422)
        ->assertJsonPath('code', 'PORTFOLIO_LIMIT');
});
