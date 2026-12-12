<?php

declare(strict_types=1);

use App\Models\TermsVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Security');

pest()->extend(TestCase::class)->in('Unit');

beforeEach(function (): void {
    Http::fake([
        'api.pwnedpasswords.com/*' => Http::response('', 200),
    ]);
});

function makeTermsVersion(array $attributes = []): TermsVersion
{
    return TermsVersion::create(array_merge([
        'nomor_versi' => '1.0',
        'berlaku_dari' => now()->subDay(),
        'ringkasan_perubahan' => 'Versi awal',
        'isi_markdown' => '# Syarat dan Ketentuan',
    ], $attributes));
}

function makeUser(array $attributes = []): User
{
    return User::factory()->create($attributes);
}

function validRegistrationPayload(TermsVersion $version): array
{
    return [
        'nama' => 'Rina Mahasiswa',
        'email' => 'rina@kampus.ac.id',
        'no_whatsapp' => '081234567890',
        'password' => 'PasswordKuat123!',
        'password_confirmation' => 'PasswordKuat123!',
        'terms_version_id' => $version->public_id,
        'setuju' => true,
    ];
}
