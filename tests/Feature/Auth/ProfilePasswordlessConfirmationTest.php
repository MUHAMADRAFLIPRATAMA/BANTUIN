<?php

declare(strict_types=1);

use App\Enums\OtpPurpose;
use App\Mail\OtpMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

it('mengizinkan akun passwordless mengubah kata sandi dengan OTP konfirmasi', function (): void {
    Mail::fake();
    $user = makeUser(['password_hash' => null]);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/profile/confirmation-otp')->assertOk();
    $code = Mail::sent(OtpMail::class)
        ->first(fn (OtpMail $mail): bool => $mail->jenis === OtpPurpose::KonfirmasiProfil)->kode;

    $this->postJson('/api/profile/password', [
        'confirmation_kode' => $code,
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ])->assertOk();

    expect(Hash::check('PasswordBaru123!', $user->fresh()->password_hash))->toBeTrue();
});

it('mengizinkan akun passwordless mengubah WhatsApp dengan OTP konfirmasi', function (): void {
    Mail::fake();
    $user = makeUser([
        'password_hash' => null,
        'no_whatsapp' => '081234567890',
    ]);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/profile/confirmation-otp')->assertOk();
    $code = Mail::sent(OtpMail::class)
        ->first(fn (OtpMail $mail): bool => $mail->jenis === OtpPurpose::KonfirmasiProfil)->kode;

    $this->patchJson('/api/profile', [
        'no_whatsapp' => '081298765432',
        'confirmation_kode' => $code,
    ])->assertOk()
        ->assertJsonPath('data.no_whatsapp', '081298765432');
});

it('mengizinkan akun passwordless mengubah email dengan konfirmasi dan OTP tujuan', function (): void {
    Mail::fake();
    $user = makeUser([
        'email' => 'lama-passwordless@kampus.ac.id',
        'password_hash' => null,
    ]);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/profile/confirmation-otp')->assertOk();
    $confirmation = Mail::sent(OtpMail::class)
        ->first(fn (OtpMail $mail): bool => $mail->jenis === OtpPurpose::KonfirmasiProfil)->kode;

    $this->postJson('/api/profile/email', [
        'email' => 'baru-passwordless@kampus.ac.id',
        'confirmation_kode' => $confirmation,
    ])->assertOk();

    $emailCode = Mail::sent(OtpMail::class)
        ->first(fn (OtpMail $mail): bool => $mail->jenis === OtpPurpose::UbahEmail)->kode;

    $this->postJson('/api/profile/confirmation-otp')->assertOk();
    $confirmation = Mail::sent(OtpMail::class)
        ->filter(fn (OtpMail $mail): bool => $mail->jenis === OtpPurpose::KonfirmasiProfil)
        ->last()->kode;

    $this->postJson('/api/profile/email/verify', [
        'email' => 'baru-passwordless@kampus.ac.id',
        'kode' => $emailCode,
        'confirmation_kode' => $confirmation,
    ])->assertOk()
        ->assertJsonPath('data.email', 'baru-passwordless@kampus.ac.id');
});

it('menolak verifikasi email ketika alamat sudah dipakai akun lain', function (): void {
    Mail::fake();
    $user = makeUser([
        'email' => 'lama-race@kampus.ac.id',
        'password_hash' => 'PasswordLama123!',
    ]);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/profile/email', [
        'email' => 'race@kampus.ac.id',
        'current_password' => 'PasswordLama123!',
    ])->assertOk();
    $code = Mail::sent(OtpMail::class)
        ->first(fn (OtpMail $mail): bool => $mail->jenis === OtpPurpose::UbahEmail)->kode;

    makeUser([
        'email' => 'race@kampus.ac.id',
        'password_hash' => 'PasswordLain123!',
    ]);

    $this->postJson('/api/profile/email/verify', [
        'email' => 'race@kampus.ac.id',
        'kode' => $code,
        'current_password' => 'PasswordLama123!',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'OTP_INVALID');

    expect($user->fresh()->email)->toBe('lama-race@kampus.ac.id');
});
