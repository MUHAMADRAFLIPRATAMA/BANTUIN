<?php

declare(strict_types=1);

use App\Models\RiwayatStatusAkun;
use App\Models\User;

it('admin menangguhkan akun dan mencatat riwayat', function (): void {
    $admin = makeAdmin();
    $target = makeUser();
    $target->createToken('laptop');

    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/users/'.$target->public_id.'/restrict', [
        'status' => 'ditangguhkan',
        'alasan' => 'Pelanggaran transaksi di luar platform.',
        'sampai' => now()->addDays(30)->toIso8601String(),
    ])->assertOk();

    expect($target->fresh()->status->value)->toBe('ditangguhkan')
        ->and(RiwayatStatusAkun::query()->where('user_id', $target->id)->count())->toBe(1)
        ->and($target->tokens()->count())->toBe(0);
});

it('menolak pembatasan akun admin lain', function (): void {
    $admin = makeAdmin();
    $otherAdmin = makeAdmin();

    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/users/'.$otherAdmin->public_id.'/restrict', [
        'status' => 'diblokir',
        'alasan' => 'Percobaan pemblokiran admin.',
    ])->assertStatus(403);
});

it('admin mengaktifkan kembali akun', function (): void {
    $admin = makeAdmin();
    $target = User::factory()->suspended()->create();

    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/users/'.$target->public_id.'/restore', [
        'alasan' => 'Banding diterima, pelanggaran tidak terbukti.',
    ])->assertOk();

    expect($target->fresh()->status->value)->toBe('aktif');
});

it('menampilkan riwayat status akun kepada admin', function (): void {
    $admin = makeAdmin();
    $target = makeUser();

    $this->actingAs($admin, 'sanctum');
    $this->postJson('/api/admin/users/'.$target->public_id.'/restrict', [
        'status' => 'ditangguhkan',
        'alasan' => 'Pelanggaran pertama.',
    ])->assertOk();

    $this->getJson('/api/admin/users/'.$target->public_id.'/status-history')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('menolak akses moderasi oleh pengguna biasa', function (): void {
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $this->getJson('/api/admin/users')->assertStatus(403);
});
