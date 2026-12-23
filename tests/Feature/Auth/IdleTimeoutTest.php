<?php

declare(strict_types=1);

use App\Http\Middleware\EnforceIdleTimeout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\TransientToken;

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

it('menolak token lama ketika cache activity hilang', function (): void {
    $user = makeUser();
    $token = $user->createToken('old-device', ['*'], now()->addHours(2));
    $token->accessToken->forceFill(['created_at' => now()->subHours(2)])->save();

    $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
        ->getJson('/api/me')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'SESSION_IDLE');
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

it('menolak transient token yang memiliki session pada API bearer', function (): void {
    $user = makeUser();
    $user->withAccessToken(new TransientToken);

    $request = Request::create('/api/me', 'GET');
    $session = app('session.store');
    $session->start();
    $request->setLaravelSession($session);
    $request->setUserResolver(fn (): mixed => $user);

    $response = app(EnforceIdleTimeout::class)->handle(
        $request,
        fn () => response('should-not-run'),
    );

    expect($response->getStatusCode())->toBe(401)
        ->and($response->getData(true)['code'])->toBe('UNAUTHENTICATED');
});
