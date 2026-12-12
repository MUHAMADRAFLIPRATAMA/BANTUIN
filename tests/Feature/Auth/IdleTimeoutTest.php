<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;

it('mengakhiri sesi setelah 30 menit tidak aktif', function (): void {
    $user = makeUser();
    $token = $user->createToken('test', ['*'], now()->addMinutes(30));

    Cache::put('auth:activity:'.$token->accessToken->id, time() - (31 * 60), now()->addHour());

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->getJson('/api/me')
        ->assertStatus(401)
        ->assertJsonPath('code', 'SESSION_IDLE');

    expect($user->tokens()->count())->toBe(0);
});

it('memperbarui aktivitas sesi pada setiap permintaan', function (): void {
    $user = makeUser();
    $token = $user->createToken('test', ['*'], now()->addMinutes(30));

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->getJson('/api/me')
        ->assertOk();

    expect(Cache::get('auth:activity:'.$token->accessToken->id))->toBeInt();
});

it('menolak akses tanpa token', function (): void {
    $this->getJson('/api/me')
        ->assertStatus(401)
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});
