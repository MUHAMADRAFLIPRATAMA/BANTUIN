<?php

declare(strict_types=1);

use App\Mail\OtpMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

it('mendaftarkan akun dan mengirim OTP', function (): void {
    Mail::fake();
    $version = makeTermsVersion();

    $response = $this->postJson('/api/auth/register', validRegistrationPayload($version));

    $response->assertCreated()
        ->assertJsonPath('success', true);

    $user = User::query()->where('email', 'rina@kampus.ac.id')->firstOrFail();

    expect($user->email_verified_at)->toBeNull()
        ->and($user->role_aktif->value)->toBe('user')
        ->and($user->password_hash)->not->toBe('PasswordKuat123!')
        ->and(OtpCode::query()->where('user_id', $user->id)->count())->toBe(1);

    Mail::assertSent(OtpMail::class);
});

it('menolak registrasi tanpa persetujuan S&K', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    $payload = validRegistrationPayload($version);
    $payload['setuju'] = false;

    $this->postJson('/api/auth/register', $payload)
        ->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_ERROR');

    expect(User::count())->toBe(0);
});

it('menolak registrasi dengan versi S&K yang belum berlaku', function (): void {
    Mail::fake();
    $version = makeTermsVersion(['berlaku_dari' => now()->addDays(3)]);

    $this->postJson('/api/auth/register', validRegistrationPayload($version))
        ->assertStatus(422)
        ->assertJsonPath('code', 'TERMS_NOT_ACCEPTED');
});

it('tidak membocorkan email yang sudah terdaftar', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    makeUser(['email' => 'rina@kampus.ac.id']);

    $response = $this->postJson('/api/auth/register', validRegistrationPayload($version));

    $response->assertCreated();
    expect(User::query()->where('email', 'rina@kampus.ac.id')->count())->toBe(1);
});

it('memverifikasi OTP dan memberi sesi', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    $this->postJson('/api/auth/register', validRegistrationPayload($version))->assertCreated();

    $code = Mail::sent(OtpMail::class)->first()->kode;

    $response = $this->postJson('/api/auth/verify-otp', [
        'email' => 'rina@kampus.ac.id',
        'kode' => $code,
    ]);

    $response->assertOk()
        ->assertJsonPath('data.user.email_terverifikasi', true)
        ->assertJsonStructure(['data' => ['token' => ['access_token', 'refresh_token', 'expires_at']]]);

    expect(User::query()->where('email', 'rina@kampus.ac.id')->first()->email_verified_at)->not->toBeNull();
});

it('menolak OTP yang salah lalu menghabiskan percobaan', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    $this->postJson('/api/auth/register', validRegistrationPayload($version))->assertCreated();

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/auth/verify-otp', [
            'email' => 'rina@kampus.ac.id',
            'kode' => '000000',
        ])->assertStatus(422);
    }

    $this->postJson('/api/auth/verify-otp', [
        'email' => 'rina@kampus.ac.id',
        'kode' => '000000',
    ])->assertStatus(429);
});

it('menolak OTP yang kedaluwarsa', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    $this->postJson('/api/auth/register', validRegistrationPayload($version))->assertCreated();
    $code = Mail::sent(OtpMail::class)->first()->kode;

    $this->travel(6)->minutes();

    $this->postJson('/api/auth/verify-otp', [
        'email' => 'rina@kampus.ac.id',
        'kode' => $code,
    ])->assertStatus(422)
        ->assertJsonPath('code', 'OTP_EXPIRED');
});

it('membatalkan kode lama ketika kirim ulang OTP', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    $this->postJson('/api/auth/register', validRegistrationPayload($version))->assertCreated();
    $oldCode = Mail::sent(OtpMail::class)->first()->kode;

    $this->postJson('/api/auth/resend-otp', ['email' => 'rina@kampus.ac.id'])->assertOk();

    $this->postJson('/api/auth/verify-otp', [
        'email' => 'rina@kampus.ac.id',
        'kode' => $oldCode,
    ])->assertStatus(422);

    $newCode = Mail::sent(OtpMail::class)->last()->kode;

    $this->postJson('/api/auth/verify-otp', [
        'email' => 'rina@kampus.ac.id',
        'kode' => $newCode,
    ])->assertOk();
});

it('memberi label email kampus untuk domain yang terdaftar', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    $payload = validRegistrationPayload($version);

    $this->postJson('/api/auth/register', $payload)->assertCreated();

    $user = User::query()->where('email', 'rina@kampus.ac.id')->firstOrFail();

    expect($user->email_kampus)->toBeTrue()
        ->and($user->email_kampus_domain)->toBe('kampus.ac.id');
});
