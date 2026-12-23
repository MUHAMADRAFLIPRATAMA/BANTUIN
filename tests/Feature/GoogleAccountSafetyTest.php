<?php

declare(strict_types=1);

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as SocialiteUser;

it('menolak linking email Google yang belum terverifikasi', function (): void {
    $user = makeUser(['email' => 'admin@kampus.ac.id']);
    $state = str_repeat('b', 64);
    Cache::put('google-oauth:'.$state, true, now()->addMinutes(10));

    $googleUser = SocialiteUser::fake([
        'id' => 'unverified-google-user',
        'email' => 'admin@kampus.ac.id',
        'email_verified' => false,
    ]);
    $provider = Mockery::mock(AbstractProvider::class);
    $provider->shouldReceive('stateless')->once()->andReturnSelf();
    $provider->shouldReceive('user')->once()->andReturn($googleUser);
    Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

    $response = $this->get('/api/v1/auth/google/callback?'.http_build_query([
        'code' => 'authorization-code',
        'state' => $state,
    ]));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('error=google_email_unverified')
        ->and($user->fresh()->google_id)->toBeNull()
        ->and($user->tokens()->count())->toBe(0)
        ->and(User::query()->count())->toBe(1);
});

it('menolak callback Google untuk akun yang dibatasi', function (): void {
    $user = makeUser([
        'email' => 'restricted@kampus.ac.id',
        'status' => UserStatus::Ditangguhkan,
    ]);
    $state = str_repeat('c', 64);
    Cache::put('google-oauth:'.$state, true, now()->addMinutes(10));

    $googleUser = SocialiteUser::fake([
        'id' => 'restricted-google-user',
        'email' => 'restricted@kampus.ac.id',
        'email_verified' => true,
    ]);
    $provider = Mockery::mock(AbstractProvider::class);
    $provider->shouldReceive('stateless')->once()->andReturnSelf();
    $provider->shouldReceive('user')->once()->andReturn($googleUser);
    Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

    $response = $this->get('/api/v1/auth/google/callback?'.http_build_query([
        'code' => 'authorization-code',
        'state' => $state,
    ]));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('error=google_account_restricted')
        ->and($user->fresh()->google_id)->toBeNull()
        ->and($user->tokens()->count())->toBe(0);
});

it('menolak registrasi Google dengan email yang belum terverifikasi', function (): void {
    $state = str_repeat('d', 64);
    Cache::put('google-registration:'.$state, [
        'google_id' => 'unverified-registration',
        'nama' => 'Unverified User',
        'email' => 'unverified@kampus.ac.id',
        'avatar' => null,
        'email_verified' => false,
    ], now()->addMinutes(10));

    $version = makeTermsVersion();

    $this->postJson('/api/v1/auth/google/register', [
        'state' => $state,
        'role' => 'pencari',
        'terms_version_id' => $version->public_id,
        'setuju' => true,
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'GOOGLE_EMAIL_UNVERIFIED');

    expect(User::query()->count())->toBe(0);
});

it('menolak registrasi Google untuk akun yang dibatasi', function (): void {
    $user = makeUser([
        'email' => 'restricted-register@kampus.ac.id',
        'status' => UserStatus::Diblokir,
    ]);
    $state = str_repeat('e', 64);
    Cache::put('google-registration:'.$state, [
        'google_id' => 'restricted-registration',
        'nama' => $user->nama,
        'email' => $user->email,
        'avatar' => null,
        'email_verified' => true,
    ], now()->addMinutes(10));

    $version = makeTermsVersion();

    $this->postJson('/api/v1/auth/google/register', [
        'state' => $state,
        'role' => 'pencari',
        'terms_version_id' => $version->public_id,
        'setuju' => true,
    ])->assertForbidden()
        ->assertJsonPath('code', 'ACCOUNT_RESTRICTED');

    expect($user->fresh()->google_id)->toBeNull()
        ->and($user->tokens()->count())->toBe(0);
});

it('tetap memberi sesi untuk registrasi Google yang terverifikasi', function (): void {
    $state = str_repeat('f', 64);
    Cache::put('google-registration:'.$state, [
        'google_id' => 'verified-registration',
        'nama' => 'Verified User',
        'email' => 'verified@kampus.ac.id',
        'avatar' => null,
        'email_verified' => true,
    ], now()->addMinutes(10));

    $version = makeTermsVersion();

    $response = $this->postJson('/api/v1/auth/google/register', [
        'state' => $state,
        'role' => 'pencari',
        'terms_version_id' => $version->public_id,
        'setuju' => true,
    ]);

    $response->assertOk()
        ->assertJsonPath('data.role', 'user')
        ->assertJsonStructure(['data' => ['token']]);
    expect(User::query()->where('email', 'verified@kampus.ac.id')->value('google_id'))
        ->toBe('verified-registration');
});

it('menolak auto-link Google ke akun email yang belum terverifikasi', function (): void {
    $user = makeUser([
        'email' => 'squatted@kampus.ac.id',
        'email_verified_at' => null,
    ]);
    $state = str_repeat('g', 64);
    Cache::put('google-oauth:'.$state, true, now()->addMinutes(10));

    $googleUser = SocialiteUser::fake([
        'id' => 'squatted-google-user',
        'email' => 'squatted@kampus.ac.id',
        'email_verified' => true,
    ]);
    $provider = Mockery::mock(AbstractProvider::class);
    $provider->shouldReceive('stateless')->once()->andReturnSelf();
    $provider->shouldReceive('user')->once()->andReturn($googleUser);
    Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

    $response = $this->get('/api/v1/auth/google/callback?'.http_build_query([
        'code' => 'authorization-code',
        'state' => $state,
    ]));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('error=google_account_conflict')
        ->and($user->fresh()->google_id)->toBeNull()
        ->and($user->fresh()->email_verified_at)->toBeNull()
        ->and($user->tokens()->count())->toBe(0);
});

it('menolak menimpa google_id yang sudah terikat akun lain', function (): void {
    $user = makeUser([
        'email' => 'existing-google@kampus.ac.id',
        'google_id' => 'existing-google-id',
    ]);
    $state = str_repeat('h', 64);
    Cache::put('google-oauth:'.$state, true, now()->addMinutes(10));

    $googleUser = SocialiteUser::fake([
        'id' => 'replacement-google-id',
        'email' => 'existing-google@kampus.ac.id',
        'email_verified' => true,
    ]);
    $provider = Mockery::mock(AbstractProvider::class);
    $provider->shouldReceive('stateless')->once()->andReturnSelf();
    $provider->shouldReceive('user')->once()->andReturn($googleUser);
    Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

    $response = $this->get('/api/v1/auth/google/callback?'.http_build_query([
        'code' => 'authorization-code',
        'state' => $state,
    ]));

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('error=google_account_conflict')
        ->and($user->fresh()->google_id)->toBe('existing-google-id')
        ->and($user->tokens()->count())->toBe(0);
});

it('mencabut sesi lama saat menautkan Google ke email terverifikasi', function (): void {
    $user = makeUser([
        'email' => 'verified-link@kampus.ac.id',
        'google_id' => null,
    ]);
    $user->createToken('old-device');
    $state = str_repeat('i', 64);
    Cache::put('google-oauth:'.$state, true, now()->addMinutes(10));

    $googleUser = SocialiteUser::fake([
        'id' => 'new-link-google-id',
        'email' => 'verified-link@kampus.ac.id',
        'email_verified' => true,
    ]);
    $provider = Mockery::mock(AbstractProvider::class);
    $provider->shouldReceive('stateless')->once()->andReturnSelf();
    $provider->shouldReceive('user')->once()->andReturn($googleUser);
    Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);

    $response = $this->get('/api/v1/auth/google/callback?'.http_build_query([
        'code' => 'authorization-code',
        'state' => $state,
    ]));

    $response->assertRedirect();
    $location = $response->headers->get('Location');
    expect($location)->toContain('/auth/callback?code=')
        ->not->toContain('access_token=')
        ->not->toContain('refresh_token=')
        ->and($user->fresh()->google_id)->toBe('new-link-google-id')
        ->and($user->tokens()->where('name', 'old-device')->exists())->toBeFalse()
        ->and($user->tokens()->count())->toBe(1);

    parse_str((string) parse_url($location, PHP_URL_QUERY), $callbackQuery);
    $this->postJson('/api/v1/auth/google/exchange', ['code' => $callbackQuery['code']])
        ->assertOk()
        ->assertJsonStructure(['data' => ['token' => ['access_token', 'refresh_token']]]);
});

it('menolak registrasi Google yang menautkan email belum terverifikasi', function (): void {
    $user = makeUser([
        'email' => 'unverified-register@kampus.ac.id',
        'email_verified_at' => null,
    ]);
    $state = str_repeat('j', 64);
    Cache::put('google-registration:'.$state, [
        'google_id' => 'unverified-register-google-id',
        'nama' => $user->nama,
        'email' => $user->email,
        'avatar' => null,
        'email_verified' => true,
    ], now()->addMinutes(10));
    $version = makeTermsVersion();

    $this->postJson('/api/v1/auth/google/register', [
        'state' => $state,
        'role' => 'pencari',
        'terms_version_id' => $version->public_id,
        'setuju' => true,
    ])->assertConflict()
        ->assertJsonPath('code', 'GOOGLE_ACCOUNT_CONFLICT');

    expect($user->fresh()->google_id)->toBeNull()
        ->and($user->tokens()->count())->toBe(0);
});

it('mengembalikan konflik saat unique Google registration terpicu saat race', function (): void {
    $state = str_repeat('k', 64);
    $email = 'race-google@kampus.ac.id';
    $googleId = 'race-google-id';
    Cache::put('google-registration:'.$state, [
        'google_id' => $googleId,
        'nama' => 'Race Google User',
        'email' => $email,
        'avatar' => null,
        'email_verified' => true,
    ], now()->addMinutes(10));
    $version = makeTermsVersion();
    $raced = false;

    User::creating(function (User $user) use (&$raced, $email, $googleId): void {
        if ($raced || $user->google_id !== $googleId) {
            return;
        }

        $raced = true;

        User::create([
            'nama' => 'Competing Google User',
            'email' => $email,
            'google_id' => 'competing-google-id',
            'avatar' => null,
        ]);
    });

    $this->postJson('/api/v1/auth/google/register', [
        'state' => $state,
        'role' => 'pencari',
        'terms_version_id' => $version->public_id,
        'setuju' => true,
    ])->assertConflict()
        ->assertJsonPath('code', 'GOOGLE_ACCOUNT_CONFLICT');

    $competing = User::query()->where('email', $email)->firstOrFail();

    expect($raced)->toBeTrue();
    expect($competing->google_id)->toBe('competing-google-id');
    expect($competing->tokens()->count())->toBe(0);
});
