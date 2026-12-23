<?php

declare(strict_types=1);

use App\Enums\OtpPurpose;
use App\Mail\OtpMail;
use App\Mail\PasswordResetMail;
use App\Services\PasswordResetService;
use Illuminate\Support\Facades\Mail;

it('mencabut tautan dan OTP reset lama setelah password profil berubah', function (): void {
    Mail::fake();
    $user = makeUser([
        'email' => 'reset-invalidate@kampus.ac.id',
        'password_hash' => 'PasswordLama123!',
    ]);

    $reset = app(PasswordResetService::class);
    $reset->sendLink($user->email);
    $reset->sendOtp($user->email);

    $token = Mail::sent(PasswordResetMail::class)->first()->token;
    $code = Mail::sent(OtpMail::class)
        ->first(fn (OtpMail $mail): bool => $mail->jenis === OtpPurpose::ResetSandi)->kode;

    $this->actingAs($user, 'sanctum');
    $this->postJson('/api/profile/password', [
        'current_password' => 'PasswordLama123!',
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ])->assertOk();

    $this->postJson('/api/auth/reset-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'PasswordReset123!',
        'password_confirmation' => 'PasswordReset123!',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'RESET_TOKEN_INVALID');

    $this->postJson('/api/auth/reset-password/otp/verify', [
        'identifier' => $user->email,
        'kode' => $code,
        'password' => 'PasswordReset123!',
        'password_confirmation' => 'PasswordReset123!',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'OTP_INVALID');
});
