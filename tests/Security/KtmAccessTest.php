<?php

declare(strict_types=1);

use App\Models\Verifikasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('hanya admin yang dapat mengakses dokumen KTM', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    $this->actingAs($provider, 'sanctum');

    $this->postJson('/api/verification', [
        'foto_ktm' => UploadedFile::fake()->image('ktm.jpg'),
        'foto_selfie' => UploadedFile::fake()->image('selfie.jpg'),
    ])->assertCreated();

    $verifikasi = Verifikasi::query()->firstOrFail();

    // Penyedia tidak boleh membuka endpoint dokumen admin.
    $this->actingAs($provider, 'sanctum');
    $this->getJson('/api/admin/verifications/'.$verifikasi->public_id)->assertStatus(403);

    // Pengguna lain juga tidak boleh.
    $other = makeUser();
    $this->actingAs($other, 'sanctum');
    $this->getJson('/api/admin/verifications/'.$verifikasi->public_id)->assertStatus(403);

    // Admin memperoleh signed URL dokumen.
    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->getJson('/api/admin/verifications/'.$verifikasi->public_id)
        ->assertOk()
        ->assertJsonStructure(['data' => ['dokumen' => ['foto_ktm_url', 'foto_selfie_url']]]);
});

it('tidak menampilkan path KTM pada status pengajuan milik penyedia', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    $this->actingAs($provider, 'sanctum');

    $this->postJson('/api/verification', [
        'foto_ktm' => UploadedFile::fake()->image('ktm.jpg'),
        'foto_selfie' => UploadedFile::fake()->image('selfie.jpg'),
    ])->assertCreated();

    $response = $this->getJson('/api/verification/mine')->assertOk();

    expect($response->json('data'))->not->toHaveKey('foto_ktm')
        ->and($response->json('data'))->not->toHaveKey('foto_selfie');
});
