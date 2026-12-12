<?php

declare(strict_types=1);

use App\Models\RefreshToken;

it('merotasi refresh token dan mencabut yang lama', function (): void {
    makeUser(['email' => 'sari@kampus.ac.id', 'password_hash' => 'PasswordKuat123!']);

    $login = $this->postJson('/api/auth/login', [
        'email' => 'sari@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ])->json('data.token');

    $oldRefresh = $login['refresh_token'];

    $refreshed = $this->postJson('/api/auth/refresh', ['refresh_token' => $oldRefresh]);

    $refreshed->assertOk()
        ->assertJsonStructure(['data' => ['token' => ['access_token', 'refresh_token']]]);

    expect($refreshed->json('data.token.refresh_token'))->not->toBe($oldRefresh);
});

it('mendeteksi pemakaian ulang refresh token dan mencabut seluruh family', function (): void {
    makeUser(['email' => 'sari@kampus.ac.id', 'password_hash' => 'PasswordKuat123!']);

    $login = $this->postJson('/api/auth/login', [
        'email' => 'sari@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ])->json('data.token');

    $oldRefresh = $login['refresh_token'];

    $newRefresh = $this->postJson('/api/auth/refresh', ['refresh_token' => $oldRefresh])
        ->json('data.token.refresh_token');

    $this->postJson('/api/auth/refresh', ['refresh_token' => $oldRefresh])
        ->assertStatus(401)
        ->assertJsonPath('code', 'REFRESH_TOKEN_REUSED');

    $this->postJson('/api/auth/refresh', ['refresh_token' => $newRefresh])
        ->assertStatus(401);

    expect(RefreshToken::query()->whereNull('revoked_at')->count())->toBe(0);
});

it('menolak refresh token yang kedaluwarsa', function (): void {
    makeUser(['email' => 'sari@kampus.ac.id', 'password_hash' => 'PasswordKuat123!']);

    $login = $this->postJson('/api/auth/login', [
        'email' => 'sari@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ])->json('data.token');

    $this->travel(31)->days();

    $this->postJson('/api/auth/refresh', ['refresh_token' => $login['refresh_token']])
        ->assertStatus(401);
});
