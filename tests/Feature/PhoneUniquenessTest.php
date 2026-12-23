<?php

declare(strict_types=1);

use App\Mail\OtpMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

it('menyamarkan registrasi nomor WhatsApp duplikat tanpa membuat sesi', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    makeUser(['no_whatsapp' => '081234567890']);

    $response = $this->postJson('/api/auth/register', validRegistrationPayload($version));

    $response->assertCreated()
        ->assertJsonPath('success', true);

    $otp = OtpCode::query()->firstOrFail();

    expect(User::query()->where('email', 'rina@kampus.ac.id')->exists())->toBeFalse()
        ->and(User::query()->count())->toBe(1)
        ->and(OtpCode::query()->count())->toBe(1)
        ->and($otp->user_id)->toBeNull();

    $code = Mail::sent(OtpMail::class)->first()->kode;

    $this->postJson('/api/auth/verify-otp', [
        'email' => 'rina@kampus.ac.id',
        'kode' => $code,
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'OTP_INVALID');
});

it('mengembalikan 422 dan rollback ketika unique WhatsApp terpicu saat race', function (): void {
    $user = makeUser([
        'email' => 'race-original@kampus.ac.id',
        'password_hash' => 'PasswordLama123!',
        'no_whatsapp' => '081234567890',
    ]);
    $target = '081277778888';
    $raced = false;

    User::saving(function (User $saving) use (&$raced, $user, $target): void {
        if (! $raced && $saving->is($user)) {
            $raced = true;

            User::create([
                'nama' => 'Competing User',
                'email' => 'race-competing@kampus.ac.id',
                'password_hash' => 'PasswordLain123!',
                'no_whatsapp' => $target,
            ]);
        }
    });

    $this->actingAs($user, 'sanctum');

    $this->patchJson('/api/profile', [
        'no_whatsapp' => $target,
        'current_password' => 'PasswordLama123!',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'WHATSAPP_ALREADY_USED');

    expect($raced)->toBeTrue()
        ->and($user->fresh()->no_whatsapp)->toBe('081234567890')
        ->and(User::query()->where('email', 'race-competing@kampus.ac.id')->exists())->toBeFalse();
});

it('menolak perubahan profil ke nomor WhatsApp milik akun lain', function (): void {
    $owner = makeUser(['no_whatsapp' => '081234567890']);
    $user = makeUser([
        'no_whatsapp' => '089999999999',
        'password_hash' => 'PasswordLama123!',
    ]);
    $this->actingAs($user, 'sanctum');

    $this->patchJson('/api/profile', [
        'no_whatsapp' => '081234567890',
        'current_password' => 'PasswordLama123!',
    ])->assertUnprocessable()
        ->assertJsonPath('code', 'WHATSAPP_ALREADY_USED');

    expect($user->fresh()->no_whatsapp)->toBe('089999999999')
        ->and($owner->fresh()->no_whatsapp)->toBe('081234567890');
});
