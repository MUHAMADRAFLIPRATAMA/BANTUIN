<?php

declare(strict_types=1);

use App\Enums\ServiceStatus;
use App\Models\Jasa;
use App\Models\Kategori;
use App\Models\LayananTerlarang;
use Illuminate\Support\Facades\Storage;

it('admin menyembunyikan dan menayangkan kembali jasa', function (): void {
    $admin = makeAdmin();
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/services/'.$jasa->public_id.'/hide', [
        'alasan' => 'Deskripsi jasa menyesatkan dan melanggar ketentuan.',
    ])->assertOk();

    expect($jasa->fresh()->status)->toBe(ServiceStatus::Disembunyikan)
        ->and($jasa->fresh()->alasan_moderasi)->not->toBeNull();

    $this->getJson('/api/services')->assertOk()->assertJsonCount(0, 'data');

    $this->postJson('/api/admin/services/'.$jasa->public_id.'/restore')->assertOk();

    expect($jasa->fresh()->status)->toBe(ServiceStatus::Aktif);
    $this->getJson('/api/services')->assertOk()->assertJsonCount(1, 'data');
});

it('menolak moderasi jasa oleh non-admin', function (): void {
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($provider, 'sanctum');

    $this->getJson('/api/admin/services')->assertStatus(403);
    $this->postJson('/api/admin/services/'.$jasa->public_id.'/hide', ['alasan' => 'Percobaan.'])->assertStatus(403);
});

it('admin mengelola aturan layanan terlarang dan berdampak pada validasi', function (): void {
    Storage::fake('local');
    $admin = makeAdmin();
    $provider = makeProvider();
    verifyProvider($provider);
    $kategori = Kategori::create(['nama' => 'Umum', 'urutan' => 1]);

    $this->actingAs($admin, 'sanctum');

    $id = $this->postJson('/api/admin/forbidden-services', [
        'kategori' => 'Penipuan',
        'kata_kunci' => 'cepat kaya, ponzi',
    ])->assertCreated()->json('data.id');

    $this->actingAs($provider, 'sanctum');

    $this->postJson('/api/provider/services', servicePayload($kategori, [
        'judul' => 'Cepat Kaya Bersama',
    ]))->assertStatus(422)->assertJsonPath('code', 'FORBIDDEN_SERVICE');

    $this->actingAs($admin, 'sanctum');
    $this->deleteJson('/api/admin/forbidden-services/'.$id)->assertOk();

    expect(LayananTerlarang::query()->where('public_id', $id)->first()->aktif)->toBeFalse();

    $this->actingAs($provider, 'sanctum');
    $this->postJson('/api/provider/services', servicePayload($kategori, [
        'judul' => 'Cepat Kaya Bersama',
        'deskripsi' => 'Program usaha mahasiswa yang legal dan transparan untuk semua.',
    ]))->assertCreated();

    expect(Jasa::query()->count())->toBe(1);
});
