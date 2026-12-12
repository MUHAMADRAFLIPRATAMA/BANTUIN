<?php

declare(strict_types=1);

use App\Mail\OtpMail;
use App\Models\RekeningPenyedia;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

function requestBankOtp(User $provider, string $kanal = 'email'): string
{
    test()->actingAs($provider, 'sanctum');

    test()->postJson('/api/provider/bank-accounts/otp', ['kanal' => $kanal])->assertOk();

    return Mail::sent(OtpMail::class)->last()->kode;
}

it('menambahkan rekening dengan nama cocok setelah OTP', function (): void {
    Mail::fake();
    $provider = makeProvider(['nama' => 'Rina Mahasiswa']);
    $code = requestBankOtp($provider);

    $this->postJson('/api/provider/bank-accounts', [
        'bank' => 'BCA',
        'nomor' => '1234567890',
        'nama_pemilik' => 'RINA MAHASISWA',
        'kanal' => 'email',
        'otp' => $code,
    ])->assertCreated()
        ->assertJsonPath('data.status_cocok', 'cocok')
        ->assertJsonPath('data.dikonfirmasi_admin', false)
        ->assertJsonPath('data.nomor_masked', '******7890');
});

it('menandai nama rekening tidak cocok', function (): void {
    Mail::fake();
    $provider = makeProvider(['nama' => 'Rina Mahasiswa']);
    $code = requestBankOtp($provider);

    $this->postJson('/api/provider/bank-accounts', [
        'bank' => 'BRI',
        'nomor' => '9876543210',
        'nama_pemilik' => 'Budi Santoso',
        'kanal' => 'email',
        'otp' => $code,
    ])->assertCreated()
        ->assertJsonPath('data.status_cocok', 'tidak_cocok');
});

it('menolak rekening dengan OTP salah', function (): void {
    Mail::fake();
    $provider = makeProvider();
    requestBankOtp($provider);

    $this->postJson('/api/provider/bank-accounts', [
        'bank' => 'BCA',
        'nomor' => '1234567890',
        'nama_pemilik' => $provider->nama,
        'kanal' => 'email',
        'otp' => '000000',
    ])->assertStatus(422);
});

it('menonaktifkan rekening lama saat mengajukan yang baru', function (): void {
    Mail::fake();
    $provider = makeProvider(['nama' => 'Rina Mahasiswa']);

    $first = requestBankOtp($provider);
    $this->postJson('/api/provider/bank-accounts', [
        'bank' => 'BCA',
        'nomor' => '1111111111',
        'nama_pemilik' => 'Rina Mahasiswa',
        'kanal' => 'email',
        'otp' => $first,
    ])->assertCreated();

    $second = requestBankOtp($provider);
    $this->postJson('/api/provider/bank-accounts', [
        'bank' => 'BNI',
        'nomor' => '2222222222',
        'nama_pemilik' => 'Rina Mahasiswa',
        'kanal' => 'email',
        'otp' => $second,
    ])->assertCreated();

    expect(RekeningPenyedia::query()->where('penyedia_id', $provider->id)->where('aktif', true)->count())->toBe(1)
        ->and(RekeningPenyedia::query()->where('nomor_hash', hash('sha256', '1111111111'))->first()->aktif)->toBeFalse();
});

it('admin mengonfirmasi rekening yang cocok', function (): void {
    Mail::fake();
    $provider = makeProvider(['nama' => 'Rina Mahasiswa']);
    $code = requestBankOtp($provider);

    $id = $this->postJson('/api/provider/bank-accounts', [
        'bank' => 'BCA',
        'nomor' => '1234567890',
        'nama_pemilik' => 'Rina Mahasiswa',
        'kanal' => 'email',
        'otp' => $code,
    ])->json('data.id');

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/bank-accounts/'.$id.'/verify', ['setuju' => true])
        ->assertOk()
        ->assertJsonPath('data.dikonfirmasi_admin', true)
        ->assertJsonPath('data.status_cocok', 'cocok');
});

it('menolak konfirmasi rekening yang namanya tidak cocok tanpa persetujuan manual', function (): void {
    Mail::fake();
    $provider = makeProvider(['nama' => 'Rina Mahasiswa']);
    $code = requestBankOtp($provider);

    $id = $this->postJson('/api/provider/bank-accounts', [
        'bank' => 'BRI',
        'nomor' => '5555555555',
        'nama_pemilik' => 'Budi Santoso',
        'kanal' => 'email',
        'otp' => $code,
    ])->json('data.id');

    $admin = makeAdmin();
    $this->actingAs($admin, 'sanctum');

    $this->postJson('/api/admin/bank-accounts/'.$id.'/verify', ['setuju' => true])
        ->assertStatus(422)
        ->assertJsonPath('code', 'BANK_NAME_MISMATCH');

    $this->postJson('/api/admin/bank-accounts/'.$id.'/verify', [
        'setuju' => true,
        'paksa_cocok' => true,
    ])->assertStatus(422)
        ->assertJsonPath('code', 'ADMIN_NOTE_REQUIRED');

    $this->postJson('/api/admin/bank-accounts/'.$id.'/verify', [
        'setuju' => true,
        'paksa_cocok' => true,
        'catatan' => 'Pemilik rekening adalah orang tua penyedia, surat kuasa terlampir.',
    ])->assertOk()
        ->assertJsonPath('data.status_cocok', 'disetujui_manual');
});
