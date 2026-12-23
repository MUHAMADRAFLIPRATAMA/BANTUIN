<?php

declare(strict_types=1);

use App\Models\RefreshToken;
use App\Services\TokenService;
use Illuminate\Support\Facades\Cache;

it('mencabut refresh family ketika access token idle', function (): void {
    $user = makeUser();
    $access = $user->createToken('idle-device', ['*'], now()->addHours(2));
    $refresh = app(TokenService::class)->issueRefreshToken($user, null, $access->accessToken->id);

    Cache::put('auth:activity:'.$access->accessToken->id, time() - (31 * 60), now()->addHour());

    $this->withHeader('Authorization', 'Bearer '.$access->plainTextToken)
        ->getJson('/api/me')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'SESSION_IDLE');

    expect($refresh['model']->fresh()->revoked_at)->not->toBeNull()
        ->and($user->tokens()->count())->toBe(0);
});

it('menolak refresh token setelah sesi idle', function (): void {
    $user = makeUser([
        'email' => 'idle-refresh@kampus.ac.id',
        'password_hash' => 'PasswordKuat123!',
    ]);

    $login = $this->postJson('/api/auth/login', [
        'email' => 'idle-refresh@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ])->assertOk()->json('data.token');

    $access = $user->tokens()->latest('id')->firstOrFail();
    Cache::put('auth:activity:'.$access->id, time() - (31 * 60), now()->addHour());

    $this->postJson('/api/auth/refresh', ['refresh_token' => $login['refresh_token']])
        ->assertUnauthorized()
        ->assertJsonPath('code', 'SESSION_IDLE');

    $refresh = RefreshToken::query()
        ->where('token_hash', hash('sha256', $login['refresh_token']))
        ->firstOrFail();

    expect($refresh->revoked_at)->not->toBeNull()
        ->and($user->tokens()->count())->toBe(0);
});

it('mempertahankan refresh family perangkat saat ini saat mencabut perangkat lain', function (): void {
    $user = makeUser([
        'email' => 'current-device@kampus.ac.id',
        'password_hash' => 'PasswordKuat123!',
    ]);

    $login = $this->postJson('/api/auth/login', [
        'email' => 'current-device@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ])->assertOk()->json('data.token');

    $currentRefresh = RefreshToken::query()
        ->where('token_hash', hash('sha256', $login['refresh_token']))
        ->firstOrFail();

    $tokens = app(TokenService::class);
    $otherAccess = $tokens->issueAccessToken($user, 'other-device');
    $otherRefresh = $tokens->issueRefreshToken($user, null, $otherAccess['access_token_id']);

    $this->withHeader('Authorization', 'Bearer '.$login['access_token'])
        ->patchJson('/api/profile', [
            'no_whatsapp' => '081298765432',
            'current_password' => 'PasswordKuat123!',
        ])->assertOk();

    expect($currentRefresh->fresh()->revoked_at)->toBeNull()
        ->and($otherRefresh['model']->fresh()->revoked_at)->not->toBeNull()
        ->and($user->tokens()->whereKey($otherAccess['access_token_id'])->exists())->toBeFalse();

    $this->postJson('/api/auth/refresh', ['refresh_token' => $login['refresh_token']])
        ->assertOk();
});

it('mencabut access token keluarga saat refresh token dipakai ulang', function (): void {
    $user = makeUser([
        'email' => 'reuse-access@kampus.ac.id',
        'password_hash' => 'PasswordKuat123!',
    ]);

    $login = $this->postJson('/api/auth/login', [
        'email' => 'reuse-access@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ])->assertOk()->json('data.token');

    $rotated = $this->postJson('/api/auth/refresh', ['refresh_token' => $login['refresh_token']])
        ->assertOk()
        ->json('data.token');

    $this->postJson('/api/auth/refresh', ['refresh_token' => $login['refresh_token']])
        ->assertUnauthorized()
        ->assertJsonPath('code', 'REFRESH_TOKEN_REUSED');

    expect($user->tokens()->count())->toBe(0)
        ->and($rotated['access_token'])->not->toBe($login['access_token']);
});
