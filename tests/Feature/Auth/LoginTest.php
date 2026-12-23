<?php

declare(strict_types=1);

use App\Enums\UserStatus;

it('masuk dengan kredensial benar', function (): void {
    $user = makeUser(['email' => 'budi@kampus.ac.id', 'password_hash' => 'PasswordKuat123!']);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'budi@kampus.ac.id',
        'password' => 'PasswordKuat123!',
        'device_name' => 'Pixel 7',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.user.id', $user->public_id)
        ->assertJsonStructure(['data' => ['token' => ['access_token', 'refresh_token']]]);

    expect($user->fresh()->terakhir_aktif_pada)->not->toBeNull();
});

it('menolak kata sandi salah dengan pesan generik', function (): void {
    makeUser(['email' => 'budi@kampus.ac.id', 'password_hash' => 'PasswordKuat123!']);

    $response = $this->postJson('/api/auth/login', [
        'email' => 'budi@kampus.ac.id',
        'password' => 'SalahSekali123!',
    ]);

    $response->assertStatus(401)
        ->assertJsonPath('code', 'INVALID_CREDENTIALS')
        ->assertJsonPath('message', 'Email atau kata sandi salah.');
});

it('menolak akun yang belum memverifikasi email', function (): void {
    makeUser([
        'email' => 'budi@kampus.ac.id',
        'password_hash' => 'PasswordKuat123!',
        'email_verified_at' => null,
    ]);

    $this->postJson('/api/auth/login', [
        'email' => 'budi@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ])->assertStatus(401)
        ->assertJsonPath('code', 'INVALID_CREDENTIALS')
        ->assertJsonPath('message', 'Email atau kata sandi salah.');
});

it('menolak akun yang ditangguhkan', function (): void {
    makeUser([
        'email' => 'budi@kampus.ac.id',
        'password_hash' => 'PasswordKuat123!',
        'status' => UserStatus::Ditangguhkan,
    ]);

    $this->postJson('/api/auth/login', [
        'email' => 'budi@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ])->assertStatus(403)
        ->assertJsonPath('code', 'ACCOUNT_RESTRICTED');
});

it('membatasi percobaan login lima kali per 15 menit', function (): void {
    makeUser(['email' => 'budi@kampus.ac.id', 'password_hash' => 'PasswordKuat123!']);

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/auth/login', [
            'email' => 'budi@kampus.ac.id',
            'password' => 'SalahSekali123!',
        ])->assertStatus(401);
    }

    $this->postJson('/api/auth/login', [
        'email' => 'budi@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ])->assertStatus(429);
});

it('mengaktifkan peran penyedia pada akun yang sama', function (): void {
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/auth/role', ['role' => 'jasa'])
        ->assertOk()
        ->assertJsonPath('data.role_aktif', 'jasa')
        ->assertJsonPath('data.punya_peran_penyedia', true);

    expect($user->fresh()->punya_peran_penyedia)->toBeTrue();
});

it('menolak aktivasi peran admin oleh pengguna', function (): void {
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/auth/role', ['role' => 'admin'])->assertStatus(422);
});
