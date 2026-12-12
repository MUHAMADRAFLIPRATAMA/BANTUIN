<?php

declare(strict_types=1);

use App\Models\Kategori;
use App\Models\TitikTemu;
use App\Models\ZonaLayanan;

it('menampilkan kategori aktif secara publik', function (): void {
    Kategori::create(['nama' => 'Desain Grafis', 'urutan' => 1]);
    Kategori::create(['nama' => 'Nonaktif', 'urutan' => 2, 'aktif' => false]);

    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nama', 'Desain Grafis');
});

it('admin dapat membuat kategori dan menonaktifkannya', function (): void {
    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $id = $this->postJson('/api/admin/categories', [
        'nama' => 'Les Privat',
        'ikon' => 'book-open',
        'urutan' => 3,
    ])->assertCreated()->json('data.id');

    expect(Kategori::query()->where('slug', 'les-privat')->exists())->toBeTrue();

    $this->patchJson('/api/admin/categories/'.$id, ['nama' => 'Les Privat & Bimbel'])
        ->assertOk()
        ->assertJsonPath('data.nama', 'Les Privat & Bimbel');

    $this->deleteJson('/api/admin/categories/'.$id)->assertOk();

    expect(Kategori::query()->where('public_id', $id)->first()->aktif)->toBeFalse();
});

it('menolak pengelolaan kategori oleh non-admin', function (): void {
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/admin/categories', ['nama' => 'Curang'])
        ->assertStatus(403);
});

it('admin mengelola zona dan titik temu', function (): void {
    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $zonaId = $this->postJson('/api/admin/zones', [
        'nama' => 'Zona Kampus Utama',
        'pusat_lat' => -6.2,
        'pusat_lng' => 106.816666,
        'radius_m' => 3000,
    ])->assertCreated()->json('data.id');

    $this->postJson('/api/admin/zones/'.$zonaId.'/meeting-points', [
        'nama' => 'Gerbang Utama',
        'lat' => -6.196,
        'lng' => 106.816666,
    ])->assertCreated();

    $zona = ZonaLayanan::query()->where('public_id', $zonaId)->firstOrFail();

    expect(TitikTemu::query()->where('zona_id', $zona->id)->count())->toBe(1);

    $this->getJson('/api/zones')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonCount(1, 'data.0.titik_temu');
});
