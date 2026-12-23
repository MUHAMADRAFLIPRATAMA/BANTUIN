<?php

declare(strict_types=1);

use App\Models\PenyediaProfil;
use App\Models\TermsAcceptance;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

it('mewajibkan persetujuan S&K pada registrasi Google', function (): void {
    $state = str_repeat('1', 64);
    Cache::put('google-registration:'.$state, [
        'google_id' => 'terms-required',
        'nama' => 'Terms Required',
        'email' => 'terms-required@kampus.ac.id',
        'avatar' => null,
        'email_verified' => true,
    ], now()->addMinutes(10));

    $this->postJson('/api/v1/auth/google/register', [
        'state' => $state,
        'role' => 'pencari',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['terms_version_id', 'setuju']);

    expect(User::query()->count())->toBe(0);
});

it('menolak versi S&K yang bukan versi terbaru', function (): void {
    $oldVersion = makeTermsVersion([
        'nomor_versi' => '1.0',
        'berlaku_dari' => now()->subDays(10),
    ]);
    makeTermsVersion([
        'nomor_versi' => '2.0',
        'berlaku_dari' => now()->subDay(),
    ]);
    $state = str_repeat('2', 64);
    Cache::put('google-registration:'.$state, [
        'google_id' => 'old-terms',
        'nama' => 'Old Terms',
        'email' => 'old-terms@kampus.ac.id',
        'avatar' => null,
        'email_verified' => true,
    ], now()->addMinutes(10));

    $this->postJson('/api/v1/auth/google/register', [
        'state' => $state,
        'role' => 'pencari',
        'terms_version_id' => $oldVersion->public_id,
        'setuju' => true,
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'TERMS_NOT_ACCEPTED');

    expect(User::query()->count())->toBe(0);
});

it('mencatat S&K dan menyiapkan peran penyedia pada registrasi Google', function (): void {
    $version = makeTermsVersion();
    $state = str_repeat('3', 64);
    Cache::put('google-registration:'.$state, [
        'google_id' => 'provider-registration',
        'nama' => 'Provider User',
        'email' => 'provider-google@kampus.ac.id',
        'avatar' => null,
        'email_verified' => true,
    ], now()->addMinutes(10));

    $response = $this->postJson('/api/v1/auth/google/register', [
        'state' => $state,
        'role' => 'penyedia',
        'terms_version_id' => $version->public_id,
        'setuju' => true,
    ]);

    $response->assertOk()
        ->assertJsonPath('data.role', 'jasa')
        ->assertJsonStructure(['data' => ['token' => ['access_token', 'refresh_token']]]);

    $user = User::query()->where('email', 'provider-google@kampus.ac.id')->firstOrFail();

    expect($user->punya_peran_penyedia)->toBeTrue()
        ->and(PenyediaProfil::query()->where('user_id', $user->id)->exists())->toBeTrue()
        ->and(TermsAcceptance::query()->where('user_id', $user->id)
            ->where('terms_version_id', $version->id)
            ->where('konteks', 'registrasi')
            ->exists())->toBeTrue();
});
