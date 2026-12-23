<?php

declare(strict_types=1);

use App\Models\TermsAcceptance;

it('menetralkan formula pada ekspor persetujuan S&K', function (): void {
    $admin = makeAdmin();
    $user = makeUser(['nama' => '=1+1']);
    $version = makeTermsVersion();

    TermsAcceptance::create([
        'user_id' => $user->id,
        'terms_version_id' => $version->id,
        'konteks' => 'registrasi',
        'diterima_pada' => now(),
        'ip' => '127.0.0.1',
        'user_agent' => '=HYPERLINK("https://evil.test")',
    ]);

    $this->actingAs($admin, 'sanctum');

    $response = $this->get('/api/admin/terms/acceptances/export');

    $response->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toContain("'=1+1")
        ->and($csv)->toContain("'=HYPERLINK")
        ->and(str_contains($csv, "\n=1+1"))->toBeFalse();
});
