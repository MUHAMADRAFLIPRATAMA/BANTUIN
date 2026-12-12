<?php

declare(strict_types=1);

use App\Models\TermsAcceptance;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

it('tidak mengizinkan registrasi menetapkan peran atau status', function (): void {
    Mail::fake();
    $version = makeTermsVersion();
    $payload = validRegistrationPayload($version);
    $payload['role_aktif'] = 'admin';
    $payload['status'] = 'aktif';
    $payload['punya_peran_penyedia'] = true;

    $this->postJson('/api/auth/register', $payload)->assertCreated();

    $user = User::query()->where('email', 'rina@kampus.ac.id')->firstOrFail();

    expect($user->role_aktif->value)->toBe('user')
        ->and($user->punya_peran_penyedia)->toBeFalse();
});

it('tidak mengizinkan klien memalsukan waktu persetujuan S&K', function (): void {
    $version = makeTermsVersion();
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/terms/accept', [
        'terms_version_id' => $version->public_id,
        'konteks' => 'pembaruan',
        'diterima_pada' => '2020-01-01T00:00:00+07:00',
        'ip' => '1.2.3.4',
    ])->assertOk();

    $acceptance = TermsAcceptance::query()->firstOrFail();

    expect($acceptance->diterima_pada->year)->toBe(now()->year)
        ->and($acceptance->ip)->not->toBe('1.2.3.4');
});
