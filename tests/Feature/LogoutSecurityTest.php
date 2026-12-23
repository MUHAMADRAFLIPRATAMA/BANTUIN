<?php

declare(strict_types=1);

use Laravel\Sanctum\PersonalAccessToken;

it('mencabut refresh session saat logout tanpa refresh token', function (): void {
    makeUser([
        'email' => 'logout@kampus.ac.id',
        'password_hash' => 'PasswordKuat123!',
    ]);

    $login = $this->postJson('/api/auth/login', [
        'email' => 'logout@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ])->assertOk()->json('data.token');

    $this->withHeader('Authorization', 'Bearer '.$login['access_token'])
        ->postJson('/api/auth/logout')
        ->assertOk();

    $this->flushHeaders();

    $this->postJson('/api/auth/refresh', [
        'refresh_token' => $login['refresh_token'],
    ])->assertUnauthorized();

    expect(PersonalAccessToken::findToken($login['access_token']))->toBeNull();
});
