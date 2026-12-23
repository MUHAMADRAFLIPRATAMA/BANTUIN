<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as SocialiteUser;

it('menerapkan rate limit pada seluruh endpoint Google OAuth', function (): void {
    foreach (['api.auth.google.redirect', 'api.auth.google.callback', 'api.auth.google.register', 'api.auth.google.exchange'] as $name) {
        $route = Route::getRoutes()->getByName($name);

        expect($route)->not->toBeNull()
            ->and($route->middleware())->toContain('throttle:api');
    }
});

it('menyimpan state satu kali pakai dan mengirimkannya ke Google', function (): void {
    $state = null;
    $provider = Mockery::mock(AbstractProvider::class);
    $provider->shouldReceive('stateless')->once()->andReturnSelf();
    $provider->shouldReceive('with')->once()->with(Mockery::on(function (array $parameters) use (&$state): bool {
        $state = $parameters['state'] ?? null;

        return is_string($state) && strlen($state) === 64;
    }))->andReturnSelf();
    $provider->shouldReceive('redirect')->once()->andReturnUsing(
        fn () => redirect()->away('https://accounts.google.com/o/oauth2/auth?state='.$state),
    );
    Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

    $response = $this->get('/api/v1/auth/google/redirect');

    $response->assertRedirect();
    expect($state)->toHaveLength(64)
        ->and(Cache::has('google-oauth:'.$state))->toBeTrue();
});

it('menolak callback dengan state missing atau invalid', function (string $case): void {
    $query = ['code' => 'authorization-code'];

    if ($case === 'invalid') {
        $query['state'] = str_repeat('x', 64);
    }

    $response = $this->get('/api/v1/auth/google/callback?'.http_build_query($query));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('error=google_state')
        ->and(User::query()->count())->toBe(0);
})->with([
    'missing' => 'missing',
    'invalid' => 'invalid',
]);

it('menerima state valid sekali dan menolak replay', function (): void {
    $user = makeUser([
        'email' => 'oauth@kampus.ac.id',
        'google_id' => 'google-user-123',
    ]);
    $state = str_repeat('a', 64);
    Cache::put('google-oauth:'.$state, true, now()->addMinutes(10));

    $googleUser = SocialiteUser::fake([
        'id' => 'google-user-123',
        'email' => 'oauth@kampus.ac.id',
        'name' => 'OAuth User',
        'email_verified' => true,
    ]);
    $provider = Mockery::mock(AbstractProvider::class);
    $provider->shouldReceive('stateless')->once()->andReturnSelf();
    $provider->shouldReceive('user')->once()->andReturn($googleUser);
    Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

    $url = '/api/v1/auth/google/callback?'.http_build_query([
        'code' => 'authorization-code',
        'state' => $state,
    ]);

    $first = $this->get($url);

    $first->assertRedirect();
    $location = $first->headers->get('Location');
    expect($location)->toContain('code=')
        ->and($location)->not->toContain('access_token=')
        ->and($user->fresh()->google_id)->toBe('google-user-123');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $callbackQuery);
    $exchange = $this->postJson('/api/v1/auth/google/exchange', ['code' => $callbackQuery['code']]);
    $exchange->assertOk()
        ->assertJsonStructure(['data' => ['token' => ['access_token', 'refresh_token']]]);

    $this->postJson('/api/v1/auth/google/exchange', ['code' => $callbackQuery['code']])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'GOOGLE_SESSION_EXPIRED');

    $second = $this->get($url);

    $second->assertRedirect();
    expect($second->headers->get('Location'))->toContain('error=google_state');
});
