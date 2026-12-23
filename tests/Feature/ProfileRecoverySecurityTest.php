<?php

declare(strict_types=1);

use App\Enums\OtpPurpose;
use App\Mail\OtpMail;
use App\Services\TokenService;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Mail;

it('menolak perubahan WhatsApp tanpa kata sandi saat ini', function (): void {
    $user = makeUser([
        'password_hash' => 'PasswordLama123!',
        'no_whatsapp' => '081234567890',
    ]);
    $this->actingAs($user, 'sanctum');

    $this->patchJson('/api/profile', [
        'no_whatsapp' => '081298765432',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors('current_password');

    expect($user->fresh()->no_whatsapp)->toBe('081234567890');
});

it('menolak perubahan email dengan kata sandi salah', function (): void {
    Mail::fake();
    $user = makeUser(['password_hash' => 'PasswordLama123!']);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/profile/email', [
        'email' => 'baru@kampus.ac.id',
        'current_password' => 'SalahBanget123!',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'INVALID_CURRENT_PASSWORD');

    Mail::assertNothingSent();
    expect($user->fresh()->email)->not->toBe('baru@kampus.ac.id');
});

it('mencabut refresh session setelah perubahan WhatsApp', function (): void {
    $user = makeUser(['password_hash' => 'PasswordLama123!']);
    $this->actingAs($user, 'sanctum');
    $refresh = app(TokenService::class)->issueRefreshToken($user);

    $this->patchJson('/api/profile', [
        'no_whatsapp' => '081298765432',
        'current_password' => 'PasswordLama123!',
    ])->assertOk();

    expect($refresh['model']->fresh()->revoked_at)->not->toBeNull();
});

it('mewajibkan OTP konfirmasi untuk perubahan recovery identifier passwordless', function (): void {
    $user = makeUser([
        'password_hash' => null,
        'no_whatsapp' => '081234567890',
    ]);
    $this->actingAs($user, 'sanctum');

    $this->patchJson('/api/profile', [
        'no_whatsapp' => '081298765432',
        'current_password' => 'PasswordLama123!',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'OTP_REQUIRED');

    expect($user->fresh()->no_whatsapp)->toBe('081234567890');
});

it('mewajibkan OTP saat pertama kali mengatur WhatsApp untuk akun passwordless', function (): void {
    Mail::fake();
    $user = makeUser([
        'password_hash' => null,
        'no_whatsapp' => null,
    ]);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/profile/confirmation-otp')->assertOk();
    $code = Mail::sent(OtpMail::class)
        ->first(fn (OtpMail $mail): bool => $mail->jenis === OtpPurpose::KonfirmasiProfil)->kode;

    $this->patchJson('/api/profile', [
        'no_whatsapp' => '081298765432',
        'confirmation_kode' => $code,
        'bio' => '@rina.demo · Mahasiswa teknik informatika',
    ])->assertOk()
        ->assertJsonPath('data.no_whatsapp', '081298765432');

    expect($user->fresh()->no_whatsapp)->toBe('081298765432');
});

it('mewajibkan kredensial untuk akun established dengan WhatsApp kosong', function (): void {
    $user = makeUser([
        'password_hash' => 'PasswordLama123!',
        'no_whatsapp' => null,
    ]);
    $this->actingAs($user, 'sanctum');

    $this->patchJson('/api/profile', [
        'no_whatsapp' => '081298765432',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('current_password');

    expect($user->fresh()->no_whatsapp)->toBeNull();
});

it('tidak meminta password atau mencabut sesi saat WhatsApp tidak berubah', function (): void {
    $user = makeUser([
        'password_hash' => 'PasswordLama123!',
        'no_whatsapp' => '081234567890',
    ]);
    $this->actingAs($user, 'sanctum');
    $refresh = app(TokenService::class)->issueRefreshToken($user);

    $this->patchJson('/api/profile', [
        'no_whatsapp' => '+6281234567890',
        'bio' => '@rina.demo · Mahasiswa teknik informatika',
    ])->assertOk();

    expect(PhoneNumber::normalize($user->fresh()->no_whatsapp))->toBe('081234567890')
        ->and($user->fresh()->bio)->toBe('@rina.demo · Mahasiswa teknik informatika')
        ->and($refresh['model']->fresh()->revoked_at)->toBeNull();
});
