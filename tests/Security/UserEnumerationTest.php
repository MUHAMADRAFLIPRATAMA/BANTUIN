<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;

it('memberi respons identik untuk email terdaftar dan tidak pada login', function (): void {
    makeUser(['email' => 'ada@kampus.ac.id', 'password_hash' => 'PasswordKuat123!']);

    $existing = $this->postJson('/api/auth/login', [
        'email' => 'ada@kampus.ac.id',
        'password' => 'SalahSekali123!',
    ]);

    $missing = $this->postJson('/api/auth/login', [
        'email' => 'tidakada@kampus.ac.id',
        'password' => 'SalahSekali123!',
    ]);

    expect($existing->status())->toBe($missing->status())
        ->and($existing->json('message'))->toBe($missing->json('message'))
        ->and($existing->json('code'))->toBe($missing->json('code'));
});

it('memberi respons identik pada registrasi email terdaftar', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    makeUser(['email' => 'ada@kampus.ac.id']);

    $payload = validRegistrationPayload($version);

    $existing = $this->postJson('/api/auth/register', $payload);
    $payload['email'] = 'baru@kampus.ac.id';
    $fresh = $this->postJson('/api/auth/register', $payload);

    expect($existing->status())->toBe($fresh->status())
        ->and($existing->json('message'))->toBe($fresh->json('message'));
});

it('memberi respons identik pada kirim ulang OTP', function (): void {
    Mail::fake();
    makeUser(['email' => 'ada@kampus.ac.id', 'email_verified_at' => null]);

    $existing = $this->postJson('/api/auth/resend-otp', ['email' => 'ada@kampus.ac.id']);
    $missing = $this->postJson('/api/auth/resend-otp', ['email' => 'tidakada@kampus.ac.id']);

    expect($existing->status())->toBe($missing->status())
        ->and($existing->json('message'))->toBe($missing->json('message'));
});
