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

it('memvalidasi S&K secara konsisten untuk email dan WhatsApp duplikat', function (): void {
    Mail::fake();
    $version = makeTermsVersion(['berlaku_dari' => now()->addDays(3)]);
    makeUser([
        'email' => 'rina@kampus.ac.id',
        'no_whatsapp' => '081222222222',
    ]);
    makeUser([
        'email' => 'other@kampus.ac.id',
        'no_whatsapp' => '081234567890',
    ]);

    $payload = validRegistrationPayload($version);
    $payload['no_whatsapp'] = '081277778888';

    $this->postJson('/api/auth/register', $payload)
        ->assertStatus(422)
        ->assertJsonPath('code', 'TERMS_NOT_ACCEPTED');

    $payload['email'] = 'new@kampus.ac.id';
    $payload['no_whatsapp'] = '081234567890';

    $this->postJson('/api/auth/register', $payload)
        ->assertStatus(422)
        ->assertJsonPath('code', 'TERMS_NOT_ACCEPTED');

    Mail::assertNothingSent();
});

it('tidak membocorkan email yang sudah terdaftar', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    makeUser(['email' => 'rina@kampus.ac.id']);

    $response = $this->postJson('/api/auth/register', validRegistrationPayload($version));

    $response->assertCreated();
    expect(User::query()->where('email', 'rina@kampus.ac.id')->count())->toBe(1)
        ->and(OtpCode::query()->firstOrFail()->user_id)->toBeNull();
    Mail::assertSent(OtpMail::class);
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
        ->assertJsonPath('code', 'OTP_INVALID')
        ->assertJsonPath('message', 'Kode verifikasi tidak valid atau sudah digunakan.');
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

it('menolak versi S&K lama meskipun masih berlaku', function (): void {
    Mail::fake();
    $oldVersion = makeTermsVersion([
        'nomor_versi' => '1.0',
        'berlaku_dari' => now()->subDays(2),
    ]);
    makeTermsVersion([
        'nomor_versi' => '2.0',
        'berlaku_dari' => now()->subDay(),
    ]);

    $this->postJson('/api/auth/register', validRegistrationPayload($oldVersion))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'TERMS_NOT_ACCEPTED');

    expect(User::query()->count())->toBe(0);
    Mail::assertNothingSent();
});

it('menyamar sebagai registrasi duplikat ketika unique email terpicu saat race', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    $raced = false;

    User::saving(function (User $user) use (&$raced): void {
        if ($raced || $user->email !== 'rina@kampus.ac.id') {
            return;
        }

        $raced = true;

        User::create([
            'nama' => 'Competing User',
            'email' => 'rina@kampus.ac.id',
            'password_hash' => 'PasswordLain123!',
            'no_whatsapp' => '081277778888',
        ]);
    });

    $this->postJson('/api/auth/register', validRegistrationPayload($version))
        ->assertCreated()
        ->assertJsonPath('success', true);

    $otp = OtpCode::query()->firstOrFail();

    expect($raced)->toBeTrue()
        ->and(User::query()->where('email', 'rina@kampus.ac.id')->exists())->toBeFalse()
        ->and($otp->user_id)->toBeNull();

    Mail::assertSent(OtpMail::class);
});

it('tidak menambah percobaan OTP real saat kode decoy dipakai', function (): void {
    Mail::fake();
    $version = makeTermsVersion();

    $this->postJson('/api/auth/register', validRegistrationPayload($version))->assertCreated();

    $realCode = Mail::sent(OtpMail::class)->first()->kode;
    $realOtp = OtpCode::query()->whereNotNull('user_id')->firstOrFail();

    $this->postJson('/api/auth/register', validRegistrationPayload($version))->assertCreated();

    $decoyCode = Mail::sent(OtpMail::class)->last()->kode;

    for ($attempt = 0; $attempt < 2; $attempt++) {
        $this->postJson('/api/auth/verify-otp', [
            'email' => 'rina@kampus.ac.id',
            'kode' => $decoyCode,
        ])->assertUnprocessable()
            ->assertJsonPath('code', 'OTP_INVALID');
    }

    expect($realOtp->fresh()->percobaan)->toBe(0)
        ->and($realOtp->fresh()->dipakai_pada)->toBeNull();

    $this->postJson('/api/auth/verify-otp', [
        'email' => 'rina@kampus.ac.id',
        'kode' => $realCode,
    ])->assertOk();
});

it('tidak membatalkan decoy untuk email lain', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    makeUser(['email' => 'first@kampus.ac.id']);
    makeUser(['email' => 'second@kampus.ac.id']);

    $firstPayload = validRegistrationPayload($version);
    $firstPayload['email'] = 'first@kampus.ac.id';
    $firstPayload['no_whatsapp'] = '081111111111';
    $this->postJson('/api/auth/register', $firstPayload)->assertCreated();

    $secondPayload = validRegistrationPayload($version);
    $secondPayload['email'] = 'second@kampus.ac.id';
    $secondPayload['no_whatsapp'] = '081222222222';
    $this->postJson('/api/auth/register', $secondPayload)->assertCreated();

    $decoys = OtpCode::query()->whereNull('user_id')->orderBy('id')->get();

    expect($decoys)->toHaveCount(2)
        ->and($decoys[0]->dipakai_pada)->toBeNull()
        ->and($decoys[1]->dipakai_pada)->toBeNull();
});

it('memilih versi S&K terbaru secara deterministik saat timestamp sama', function (): void {
    Mail::fake();
    $timestamp = now();
    $oldVersion = makeTermsVersion([
        'nomor_versi' => '1.0',
        'berlaku_dari' => $timestamp,
    ]);
    $currentVersion = makeTermsVersion([
        'nomor_versi' => '2.0',
        'berlaku_dari' => $timestamp,
    ]);

    $this->postJson('/api/auth/register', validRegistrationPayload($oldVersion))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'TERMS_NOT_ACCEPTED');

    $this->postJson('/api/auth/register', validRegistrationPayload($currentVersion))
        ->assertCreated();

    Mail::assertSent(OtpMail::class);
});
