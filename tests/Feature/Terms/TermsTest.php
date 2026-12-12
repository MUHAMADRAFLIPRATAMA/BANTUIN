<?php

declare(strict_types=1);

use App\Models\TermsAcceptance;
use Illuminate\Support\Facades\DB;

it('menampilkan versi S&K yang berlaku', function (): void {
    makeTermsVersion();

    $this->getJson('/api/terms/current')
        ->assertOk()
        ->assertJsonPath('data.nomor_versi', '1.0')
        ->assertJsonStructure(['data' => ['id', 'nomor_versi', 'isi_markdown']]);
});

it('mencatat persetujuan S&K secara tetap', function (): void {
    $version = makeTermsVersion();
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/terms/accept', [
        'terms_version_id' => $version->public_id,
        'konteks' => 'pembaruan',
    ])->assertOk();

    $id = $response->json('data.id');

    expect(TermsAcceptance::query()->where('user_id', $user->id)->count())->toBe(1);

    $acceptance = TermsAcceptance::query()->firstOrFail();

    expect(fn () => $acceptance->update(['ip' => '1.1.1.1']))->toThrow(LogicException::class);

    DB::table('terms_acceptance')->where('id', $acceptance->id)->update(['ip' => '1.1.1.1']);

    expect(TermsAcceptance::query()->firstOrFail()->ip)->not->toBe('1.1.1.1');
    expect($id)->not->toBeNull();
});

it('idempoten untuk konteks yang sama', function (): void {
    $version = makeTermsVersion();
    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $first = $this->postJson('/api/terms/accept', [
        'terms_version_id' => $version->public_id,
        'konteks' => 'pembaruan',
    ])->json('data.id');

    $second = $this->postJson('/api/terms/accept', [
        'terms_version_id' => $version->public_id,
        'konteks' => 'pembaruan',
    ])->json('data.id');

    expect($first)->toBe($second)
        ->and(TermsAcceptance::count())->toBe(1);
});

it('hanya menampilkan riwayat persetujuan milik sendiri', function (): void {
    $version = makeTermsVersion();
    $user = makeUser();
    $other = makeUser();

    TermsAcceptance::create([
        'user_id' => $other->id,
        'terms_version_id' => $version->id,
        'konteks' => 'registrasi',
        'diterima_pada' => now(),
    ]);

    $this->actingAs($user, 'sanctum');

    $this->getJson('/api/terms/acceptances/mine')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
