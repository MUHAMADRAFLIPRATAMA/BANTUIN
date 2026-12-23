<?php

declare(strict_types=1);

use App\Enums\UserStatus;
use App\Mail\OtpMail;
use Illuminate\Support\Facades\Mail;

it('menganonimkan akun saat dihapus', function (): void {
    $user = makeUser([
        'nama' => 'Nama Asli',
        'email' => 'hapus@kampus.ac.id',
        'password_hash' => 'PasswordKuat123!',
        'google_id' => 'google-identity-to-remove',
        'avatar' => 'https://example.test/avatar.jpg',
        'foto' => 'avatars/old.jpg',
        'no_whatsapp' => '081234567890',
    ]);
    $user->createToken('test');
    $this->actingAs($user, 'sanctum');

    $this->deleteJson('/api/account', ['password' => 'PasswordKuat123!'])
        ->assertOk();

    $fresh = $user->fresh();

    expect($fresh->nama)->toBe('Pengguna Dihapus')
        ->and($fresh->email)->not->toBe('hapus@kampus.ac.id')
        ->and($fresh->status)->toBe(UserStatus::Nonaktif)
        ->and($fresh->dihapus_pada)->not->toBeNull()
        ->and($fresh->anonimisasi_pada)->not->toBeNull()
        ->and($fresh->no_whatsapp)->toBeNull()
        ->and($fresh->no_whatsapp_hash)->toBeNull()
        ->and($fresh->google_id)->toBeNull()
        ->and($fresh->avatar)->toBeNull()
        ->and($fresh->foto)->toBeNull()
        ->and($fresh->email_verified_at)->toBeNull()
        ->and($fresh->email_kampus)->toBeFalse()
        ->and($fresh->email_kampus_domain)->toBeNull()
        ->and($fresh->remember_token)->toBeNull()
        ->and($fresh->tokens()->count())->toBe(0);
});

it('menyembunyikan penyedia yang dianonimkan dari katalog publik', function (): void {
    $provider = makeProvider(['password_hash' => 'PasswordKuat123!']);
    $jasa = makeService($provider);

    $this->getJson('/api/services/'.$jasa->public_id.'/reviews')->assertOk();

    $this->actingAs($provider, 'sanctum');

    $this->deleteJson('/api/account', ['password' => 'PasswordKuat123!'])
        ->assertOk();

    $this->getJson('/api/providers/'.$provider->public_id)->assertNotFound();
    $this->getJson('/api/services/'.$jasa->public_id)->assertNotFound();
    $this->getJson('/api/services/'.$jasa->public_id.'/reviews')->assertNotFound();

    $catalog = $this->getJson('/api/services')->assertOk();

    expect(collect($catalog->json('data'))->pluck('id'))->not->toContain($jasa->public_id)
        ->and($provider->fresh()->penyediaProfil->nama_tampilan)->toBe('Penyedia Dihapus')
        ->and($provider->fresh()->penyediaProfil->bio)->toBeNull()
        ->and($provider->fresh()->penyediaProfil->foto)->toBeNull();
});

it('menolak hapus akun dengan kata sandi salah', function (): void {
    $user = makeUser(['password_hash' => 'PasswordKuat123!']);
    $this->actingAs($user, 'sanctum');

    $this->deleteJson('/api/account', ['password' => 'SalahSekali123!'])
        ->assertStatus(422);

    expect($user->fresh()->status)->toBe(UserStatus::Aktif);
});

it('mewajibkan OTP untuk menghapus akun tanpa password', function (): void {
    $user = makeUser(['password_hash' => null]);
    $this->actingAs($user, 'sanctum');

    $this->deleteJson('/api/account')
        ->assertUnprocessable()
        ->assertJsonPath('code', 'OTP_REQUIRED');

    expect($user->fresh()->status)->toBe(UserStatus::Aktif)
        ->and($user->fresh()->dihapus_pada)->toBeNull();
});

it('menganonimkan akun tanpa password setelah OTP email valid', function (): void {
    Mail::fake();
    $user = makeUser([
        'email' => 'google-only@kampus.ac.id',
        'password_hash' => null,
    ]);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/account/otp')->assertOk();
    $code = Mail::sent(OtpMail::class)->first()->kode;

    $this->deleteJson('/api/account', ['kode' => $code])
        ->assertOk();

    $fresh = $user->fresh();

    expect($fresh->status)->toBe(UserStatus::Nonaktif)
        ->and($fresh->dihapus_pada)->not->toBeNull()
        ->and($fresh->tokens()->count())->toBe(0);
});

it('menolak permintaan OTP hapus akun untuk akun berpassword', function (): void {
    $user = makeUser(['password_hash' => 'PasswordKuat123!']);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/account/otp')
        ->assertUnprocessable()
        ->assertJsonPath('code', 'PASSWORD_AUTH_REQUIRED');
});
