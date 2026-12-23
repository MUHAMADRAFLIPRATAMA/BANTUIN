<?php

declare(strict_types=1);

use App\Mail\OtpMail;
use Illuminate\Support\Facades\Mail;

it('tidak membocorkan email terdaftar sebelum password diverifikasi', function (): void {
    $user = makeUser([
        'email' => 'privacy-current@kampus.ac.id',
        'password_hash' => 'PasswordLama123!',
    ]);
    makeUser([
        'email' => 'privacy-target@kampus.ac.id',
        'password_hash' => 'PasswordLain123!',
    ]);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/profile/email', [
        'email' => 'privacy-target@kampus.ac.id',
        'current_password' => 'SalahBanget123!',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'INVALID_CURRENT_PASSWORD');
});

it('tidak membocorkan email terdaftar sebelum verifikasi perubahan email', function (): void {
    $user = makeUser([
        'email' => 'privacy-verify@kampus.ac.id',
        'password_hash' => 'PasswordLama123!',
    ]);
    makeUser([
        'email' => 'privacy-verify-target@kampus.ac.id',
        'password_hash' => 'PasswordLain123!',
    ]);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/profile/email/verify', [
        'email' => 'privacy-verify-target@kampus.ac.id',
        'kode' => '123456',
        'current_password' => 'SalahBanget123!',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'INVALID_CURRENT_PASSWORD');
});

it('menyamarkan email terdaftar meskipun kredensial benar', function (): void {
    Mail::fake();
    $user = makeUser([
        'email' => 'privacy-correct@kampus.ac.id',
        'password_hash' => 'PasswordLama123!',
    ]);
    makeUser([
        'email' => 'privacy-correct-target@kampus.ac.id',
        'password_hash' => 'PasswordLain123!',
    ]);
    $this->actingAs($user, 'sanctum');
    $message = 'Jika email tersedia, kode verifikasi telah dikirim ke email baru.';

    $this->postJson('/api/profile/email', [
        'email' => 'privacy-correct-target@kampus.ac.id',
        'current_password' => 'PasswordLama123!',
    ])->assertOk()
        ->assertJsonPath('message', $message);
    Mail::assertNothingSent();

    $this->postJson('/api/profile/email/verify', [
        'email' => 'privacy-correct-target@kampus.ac.id',
        'kode' => '123456',
        'current_password' => 'PasswordLama123!',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'OTP_INVALID');

    $this->postJson('/api/profile/email', [
        'email' => 'privacy-correct-available@kampus.ac.id',
        'current_password' => 'PasswordLama123!',
    ])->assertOk()
        ->assertJsonPath('message', $message);
    Mail::assertSent(OtpMail::class);
});
