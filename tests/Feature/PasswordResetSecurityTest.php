<?php

declare(strict_types=1);

use App\Mail\OtpMail;
use App\Mail\PasswordResetMail;
use App\Models\AuditLog;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

it('menyamarkan login untuk email belum terverifikasi dan email tidak terdaftar', function (): void {
    makeUser([
        'email' => 'unverified-login@kampus.ac.id',
        'password_hash' => 'PasswordKuat123!',
        'email_verified_at' => null,
    ]);

    $existing = $this->postJson('/api/auth/login', [
        'email' => 'unverified-login@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ]);
    $missing = $this->postJson('/api/auth/login', [
        'email' => 'missing-login@kampus.ac.id',
        'password' => 'PasswordKuat123!',
    ]);

    expect($existing->status())->toBe(401)
        ->and($missing->status())->toBe(401)
        ->and($existing->json('message'))->toBe($missing->json('message'))
        ->and($existing->json('code'))->toBe($missing->json('code'));
});

it('menyamarkan OTP kedaluwarsa untuk identifier yang tidak terdaftar', function (): void {
    Mail::fake();
    makeUser(['email' => 'expired-reset@kampus.ac.id']);

    $this->postJson('/api/auth/reset-password/otp', [
        'identifier' => 'expired-reset@kampus.ac.id',
    ])->assertOk();
    $code = Mail::sent(OtpMail::class)->first()->kode;

    $this->travel(31)->minutes();

    $expired = $this->postJson('/api/auth/reset-password/otp/verify', [
        'identifier' => 'expired-reset@kampus.ac.id',
        'kode' => $code,
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ]);
    $missing = $this->postJson('/api/auth/reset-password/otp/verify', [
        'identifier' => 'missing-reset@kampus.ac.id',
        'kode' => $code,
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ]);

    expect($expired->status())->toBe(422)
        ->and($missing->status())->toBe(422)
        ->and($expired->json('message'))->toBe($missing->json('message'))
        ->and($expired->json('code'))->toBe($missing->json('code'));
});

it('menolak replay tautan reset tanpa mengubah kata sandi lagi', function (): void {
    Mail::fake();
    $user = makeUser([
        'email' => 'replay-reset@kampus.ac.id',
        'password_hash' => 'PasswordLama123!',
    ]);

    $this->postJson('/api/auth/forgot-password', [
        'email' => 'replay-reset@kampus.ac.id',
    ])->assertOk();
    $token = Mail::sent(PasswordResetMail::class)->first()->token;

    $this->postJson('/api/auth/reset-password', [
        'email' => 'replay-reset@kampus.ac.id',
        'token' => $token,
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ])->assertOk();

    $this->postJson('/api/auth/reset-password', [
        'email' => 'replay-reset@kampus.ac.id',
        'token' => $token,
        'password' => 'PasswordLain123!',
        'password_confirmation' => 'PasswordLain123!',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'RESET_TOKEN_INVALID');

    expect(Hash::check('PasswordBaru123!', $user->fresh()->password_hash))->toBeTrue()
        ->and(Hash::check('PasswordLain123!', $user->fresh()->password_hash))->toBeFalse();
});

it('mengembalikan OTP dan password jika audit gagal dalam transaksi reset', function (): void {
    Mail::fake();
    $user = makeUser([
        'email' => 'atomic-reset@kampus.ac.id',
        'password_hash' => 'PasswordLama123!',
    ]);

    $this->postJson('/api/auth/reset-password/otp', [
        'identifier' => 'atomic-reset@kampus.ac.id',
    ])->assertOk();
    $code = Mail::sent(OtpMail::class)->first()->kode;

    AuditLog::creating(function (): void {
        throw new RuntimeException('forced audit failure');
    });

    $this->withoutExceptionHandling();

    try {
        $this->postJson('/api/auth/reset-password/otp/verify', [
            'identifier' => 'atomic-reset@kampus.ac.id',
            'kode' => $code,
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ]);
        $this->fail('Reset seharusnya gagal karena audit log dipaksa error.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('forced audit failure');
    }

    $otp = OtpCode::query()->where('user_id', $user->id)->firstOrFail();

    expect(Hash::check('PasswordLama123!', $user->fresh()->password_hash))->toBeTrue()
        ->and($otp->fresh()->dipakai_pada)->toBeNull()
        ->and(User::query()->where('email', 'atomic-reset@kampus.ac.id')->count())->toBe(1);
});

it('menolak OTP WhatsApp pada adapter log tanpa membuat kode', function (): void {
    config()->set('services.whatsapp.driver', 'log');
    $user = makeUser(['no_whatsapp' => '081234567890']);

    $known = $this->postJson('/api/auth/reset-password/otp', [
        'identifier' => '081234567890',
    ]);
    $unknown = $this->postJson('/api/auth/reset-password/otp', [
        'identifier' => '089999999999',
    ]);

    expect($known->status())->toBe(422)
        ->and($unknown->status())->toBe(422)
        ->and($known->json('code'))->toBe('WHATSAPP_UNAVAILABLE')
        ->and($unknown->json('code'))->toBe($known->json('code'))
        ->and(OtpCode::query()->where('user_id', $user->id)->count())->toBe(0);
});

it('mengirim dan memverifikasi OTP melalui adapter WhatsApp HTTP', function (): void {
    config()->set('services.whatsapp.driver', 'http');
    config()->set('services.whatsapp.base_url', 'https://whatsapp.test');
    config()->set('services.whatsapp.key', 'testing-key');
    Http::fake([
        'https://whatsapp.test/messages' => Http::response([], 200),
    ]);
    $user = makeUser([
        'no_whatsapp' => '081234567890',
        'password_hash' => 'PasswordLama123!',
    ]);

    $this->postJson('/api/auth/reset-password/otp', [
        'identifier' => '081234567890',
    ])->assertOk();

    $code = null;
    Http::assertSent(function ($request) use (&$code): bool {
        if ($request->url() !== 'https://whatsapp.test/messages') {
            return false;
        }

        $message = (string) ($request->data()['message'] ?? '');

        if (preg_match('/:\s*(\\d{6})\\./', $message, $matches) !== 1) {
            return false;
        }

        $code = $matches[1];

        return true;
    });

    expect($code)->not->toBeNull();

    $this->postJson('/api/auth/reset-password/otp/verify', [
        'identifier' => '081234567890',
        'kode' => $code,
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ])->assertOk();

    expect(Hash::check('PasswordBaru123!', $user->fresh()->password_hash))->toBeTrue();
});

it('membatalkan OTP ketika pengiriman WhatsApp gagal', function (): void {
    config()->set('services.whatsapp.driver', 'http');
    config()->set('services.whatsapp.base_url', 'https://whatsapp.test');
    config()->set('services.whatsapp.key', 'testing-key');
    Http::fake([
        'https://whatsapp.test/messages' => Http::response([], 500),
    ]);
    $user = makeUser(['no_whatsapp' => '081234567890']);

    $this->postJson('/api/auth/reset-password/otp', [
        'identifier' => '081234567890',
    ])->assertStatus(503)
        ->assertJsonPath('code', 'WHATSAPP_DELIVERY_FAILED');

    $otp = OtpCode::query()->where('user_id', $user->id)->firstOrFail();

    expect($otp->dipakai_pada)->not->toBeNull();
});
