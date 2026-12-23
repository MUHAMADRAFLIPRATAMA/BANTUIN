<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

it('menolak kata sandi registrasi yang terlalu pendek', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    $payload = validRegistrationPayload($version);
    $payload['password'] = 'Pendek12!';
    $payload['password_confirmation'] = 'Pendek12!';

    $this->postJson('/api/auth/register', $payload)
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors('password');

    expect(User::query()->count())->toBe(0);
});

it('menolak kata sandi registrasi yang terlalu panjang', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    $payload = validRegistrationPayload($version);
    $payload['password'] = str_repeat('A', 256);
    $payload['password_confirmation'] = $payload['password'];

    $this->postJson('/api/auth/register', $payload)
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors('password');

    expect(User::query()->count())->toBe(0);
});

it('menolak kata sandi registrasi yang sudah bocor', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    $payload = validRegistrationPayload($version);
    $password = 'PasswordKuat123!';
    $payload['password'] = $password;
    $payload['password_confirmation'] = $password;
    $suffix = strtoupper(substr(sha1($password), 5));

    Http::swap(new HttpFactory);
    $this->app->forgetInstance(UncompromisedVerifier::class);

    Http::fake([
        'https://api.pwnedpasswords.com/range/*' => Http::response($suffix.':42'),
    ]);

    $this->postJson('/api/auth/register', $payload)
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors('password');

    expect(User::query()->count())->toBe(0);
});
