<?php

declare(strict_types=1);

use App\Mail\OtpMail;
use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

it('mengirim tautan reset dan mengganti kata sandi sekali pakai', function (): void {
    Mail::fake();
    $user = makeUser(['email' => 'dewi@kampus.ac.id', 'password_hash' => 'PasswordLama123!']);

    $this->postJson('/api/auth/forgot-password', ['email' => 'dewi@kampus.ac.id'])
        ->assertOk();

    $token = Mail::sent(PasswordResetMail::class)->first()->token;

    $this->postJson('/api/auth/reset-password', [
        'email' => 'dewi@kampus.ac.id',
        'token' => $token,
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ])->assertOk();

    $this->postJson('/api/auth/login', [
        'email' => 'dewi@kampus.ac.id',
        'password' => 'PasswordBaru123!',
    ])->assertOk();

    $this->postJson('/api/auth/reset-password', [
        'email' => 'dewi@kampus.ac.id',
        'token' => $token,
        'password' => 'PasswordLain123!',
        'password_confirmation' => 'PasswordLain123!',
    ])->assertStatus(422);
});

it('menolak tautan reset yang kedaluwarsa setelah 30 menit', function (): void {
    Mail::fake();
    makeUser(['email' => 'dewi@kampus.ac.id']);

    $this->postJson('/api/auth/forgot-password', ['email' => 'dewi@kampus.ac.id'])->assertOk();
    $token = Mail::sent(PasswordResetMail::class)->first()->token;

    $this->travel(31)->minutes();

    $this->postJson('/api/auth/reset-password', [
        'email' => 'dewi@kampus.ac.id',
        'token' => $token,
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ])->assertStatus(422)
        ->assertJsonPath('code', 'RESET_TOKEN_EXPIRED');
});

it('mengembalikan respons generik untuk email yang tidak terdaftar', function (): void {
    Mail::fake();

    $this->postJson('/api/auth/forgot-password', ['email' => 'tidakada@kampus.ac.id'])
        ->assertOk()
        ->assertJsonPath('success', true);

    Mail::assertNothingSent();
});

it('mereset kata sandi melalui OTP email', function (): void {
    Mail::fake();
    makeUser(['email' => 'dewi@kampus.ac.id', 'password_hash' => 'PasswordLama123!']);

    $this->postJson('/api/auth/reset-password/otp', ['identifier' => 'dewi@kampus.ac.id'])->assertOk();
    $code = Mail::sent(OtpMail::class)->first()->kode;

    $this->postJson('/api/auth/reset-password/otp/verify', [
        'identifier' => 'dewi@kampus.ac.id',
        'kode' => $code,
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ])->assertOk();

    expect(Hash::check(
        'PasswordBaru123!',
        User::query()->where('email', 'dewi@kampus.ac.id')->first()->password_hash,
    ))->toBeTrue();
});
