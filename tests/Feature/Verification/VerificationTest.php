<?php

declare(strict_types=1);

use App\Models\Verifikasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('menerima pengajuan verifikasi penyedia', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    $this->actingAs($provider, 'sanctum');

    $response = $this->postJson('/api/verification', [
        'foto_ktm' => UploadedFile::fake()->image('ktm.jpg', 800, 500),
        'foto_selfie' => UploadedFile::fake()->image('selfie.jpg', 600, 600),
    ]);

    $response->assertCreated()->assertJsonPath('data.status', 'menunggu');

    $verifikasi = Verifikasi::query()->firstOrFail();

    expect($verifikasi->user_id)->toBe($provider->id)
        ->and($verifikasi->foto_ktm)->not->toBeNull()
        ->and($provider->penyediaProfil->status_verifikasi->value)->toBe('menunggu');

    Storage::disk('local')->assertExists($verifikasi->foto_ktm);
});

it('menolak pengajuan ganda saat masih menunggu', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    $this->actingAs($provider, 'sanctum');

    $payload = [
        'foto_ktm' => UploadedFile::fake()->image('ktm.jpg'),
        'foto_selfie' => UploadedFile::fake()->image('selfie.jpg'),
    ];

    $this->postJson('/api/verification', $payload)->assertCreated();
    $this->postJson('/api/verification', $payload)->assertStatus(409);
});

it('menolak pengajuan dari akun tanpa peran penyedia', function (): void {
    Storage::fake('local');
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/verification', [
        'foto_ktm' => UploadedFile::fake()->image('ktm.jpg'),
        'foto_selfie' => UploadedFile::fake()->image('selfie.jpg'),
    ])->assertStatus(403);
});

it('menyetujui verifikasi dan mengaktifkan badge', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    $admin = makeAdmin();

    $this->actingAs($provider, 'sanctum');
    $this->postJson('/api/verification', [
        'foto_ktm' => UploadedFile::fake()->image('ktm.jpg'),
        'foto_selfie' => UploadedFile::fake()->image('selfie.jpg'),
    ])->assertCreated();

    $verifikasi = Verifikasi::query()->firstOrFail();

    $this->actingAs($admin, 'sanctum');
    $this->postJson('/api/admin/verifications/'.$verifikasi->public_id.'/approve')
        ->assertOk()
        ->assertJsonPath('data.status', 'terverifikasi');

    expect($provider->fresh()->penyediaProfil->status_verifikasi->value)->toBe('terverifikasi');
});

it('menolak verifikasi tanpa alasan', function (): void {
    Storage::fake('local');
    $provider = makeProvider();
    $admin = makeAdmin();

    $this->actingAs($provider, 'sanctum');
    $this->postJson('/api/verification', [
        'foto_ktm' => UploadedFile::fake()->image('ktm.jpg'),
        'foto_selfie' => UploadedFile::fake()->image('selfie.jpg'),
    ])->assertCreated();

    $verifikasi = Verifikasi::query()->firstOrFail();

    $this->actingAs($admin, 'sanctum');
    $this->postJson('/api/admin/verifications/'.$verifikasi->public_id.'/reject', [])
        ->assertStatus(422);

    $this->postJson('/api/admin/verifications/'.$verifikasi->public_id.'/reject', [
        'alasan' => 'Foto KTM tidak terbaca dengan jelas.',
    ])->assertOk()
        ->assertJsonPath('data.status', 'ditolak');

    expect($verifikasi->fresh()->catatan_admin)->toBe('Foto KTM tidak terbaca dengan jelas.');
});

it('menyetujui verifikasi secara massal', function (): void {
    Storage::fake('local');
    $admin = makeAdmin();
    $ids = [];

    foreach (range(1, 2) as $index) {
        $provider = makeProvider();
        $this->actingAs($provider, 'sanctum');
        $ids[] = $this->postJson('/api/verification', [
            'foto_ktm' => UploadedFile::fake()->image('ktm'.$index.'.jpg'),
            'foto_selfie' => UploadedFile::fake()->image('selfie'.$index.'.jpg'),
        ])->json('data.id');
    }

    $this->actingAs($admin, 'sanctum');
    $this->postJson('/api/admin/verifications/bulk-approve', ['ids' => $ids])
        ->assertOk()
        ->assertJsonPath('data.disetujui', 2);

    expect(Verifikasi::query()->where('status', 'terverifikasi')->count())->toBe(2);
});
