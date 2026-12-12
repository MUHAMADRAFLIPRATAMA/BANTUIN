<?php

declare(strict_types=1);

use App\Enums\UserStatus;

it('menganonimkan akun saat dihapus', function (): void {
    $user = makeUser([
        'nama' => 'Nama Asli',
        'email' => 'hapus@kampus.ac.id',
        'password_hash' => 'PasswordKuat123!',
    ]);
    $user->createToken('test');
    $this->actingAs($user, 'sanctum');

    $this->deleteJson('/api/account', ['password' => 'PasswordKuat123!'])
        ->assertOk();

    $fresh = $user->fresh();

    expect($fresh->nama)->toBe('Pengguna Dihapus')
        ->and($fresh->email)->not->toBe('hapus@kampus.ac.id')
        ->and($fresh->status)->toBe(UserStatus::Nonaktif)
        ->and($fresh->dihapus_pada)->not->toBeNull()
        ->and($fresh->anonimisasi_pada)->not->toBeNull()
        ->and($fresh->no_whatsapp)->toBeNull()
        ->and($fresh->tokens()->count())->toBe(0);
});

it('menolak hapus akun dengan kata sandi salah', function (): void {
    $user = makeUser(['password_hash' => 'PasswordKuat123!']);
    $this->actingAs($user, 'sanctum');

    $this->deleteJson('/api/account', ['password' => 'SalahSekali123!'])
        ->assertStatus(422);

    expect($user->fresh()->status)->toBe(UserStatus::Aktif);
});
