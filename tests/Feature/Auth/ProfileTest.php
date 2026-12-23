<?php

declare(strict_types=1);

use App\Mail\OtpMail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

it('memperbarui nama, bio, dan nomor WhatsApp', function (): void {
    $user = makeUser(['password_hash' => 'PasswordLama123!']);
    $this->actingAs($user, 'sanctum');

    $this->patchJson('/api/profile', [
        'nama' => 'Nama Baru',
        'bio' => 'Mahasiswa teknik informatika',
        'no_whatsapp' => '081298765432',
        'current_password' => 'PasswordLama123!',
    ])->assertOk()
        ->assertJsonPath('data.nama', 'Nama Baru');

    expect($user->fresh()->no_whatsapp)->toBe('081298765432');
});

it('mengabaikan upaya mass assignment field sensitif', function (): void {
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $this->patchJson('/api/profile', [
        'nama' => 'Nama Baru',
        'role_aktif' => 'admin',
        'status' => 'diblokir',
    ])->assertOk();

    $fresh = $user->fresh();

    expect($fresh->role_aktif->value)->toBe('user')
        ->and($fresh->status->value)->toBe('aktif');
});

it('mengubah kata sandi dengan konfirmasi kata sandi lama', function (): void {
    $user = makeUser(['password_hash' => 'PasswordLama123!']);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/profile/password', [
        'current_password' => 'SalahBanget123!',
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ])->assertStatus(422);

    $this->postJson('/api/profile/password', [
        'current_password' => 'PasswordLama123!',
        'password' => 'PasswordBaru123!',
        'password_confirmation' => 'PasswordBaru123!',
    ])->assertOk();

    expect(Hash::check('PasswordBaru123!', $user->fresh()->password_hash))->toBeTrue();
});

it('mengubah email hanya setelah verifikasi OTP', function (): void {
    Mail::fake();
    $user = makeUser(['email' => 'lama@kampus.ac.id', 'password_hash' => 'PasswordLama123!']);
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/profile/email', [
        'email' => 'baru@kampus.ac.id',
        'current_password' => 'PasswordLama123!',
    ])->assertOk();
    $code = Mail::sent(OtpMail::class)->first()->kode;

    $this->postJson('/api/profile/email/verify', [
        'email' => 'baru@kampus.ac.id',
        'kode' => $code,
        'current_password' => 'PasswordLama123!',
    ])->assertOk()
        ->assertJsonPath('data.email', 'baru@kampus.ac.id');
});

it('menyimpan foto profil pada disk privat', function (): void {
    Storage::fake('local');
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/profile/avatar', [
        'foto' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
    ]);

    $response->assertOk()->assertJsonStructure(['data' => ['foto_url']]);

    $path = $user->fresh()->foto;

    expect($path)->not->toBeNull();
    Storage::disk('local')->assertExists($path);
});

it('menolak berkas yang menyamar sebagai gambar', function (): void {
    Storage::fake('local');
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/profile/avatar', [
        'foto' => UploadedFile::fake()->createWithContent('evil.jpg', '<?php echo "pwned"; ?>'),
    ])->assertStatus(422)
        ->assertJsonPath('code', 'UPLOAD_INVALID_TYPE');
});
