<?php

declare(strict_types=1);

use App\Models\TermsAcceptance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('memecah ekspor persetujuan saat data melebihi satu chunk', function (): void {
    $admin = makeAdmin();
    $version = makeTermsVersion();
    $users = User::factory()->count(501)->create();

    foreach ($users as $user) {
        TermsAcceptance::create([
            'user_id' => $user->id,
            'terms_version_id' => $version->id,
            'konteks' => 'registrasi',
            'diterima_pada' => now(),
            'ip' => '127.0.0.1',
            'user_agent' => 'Pest',
        ]);
    }

    $this->actingAs($admin, 'sanctum');
    DB::enableQueryLog();

    $response = $this->get('/api/admin/terms/acceptances/export');

    $response->assertOk();
    $csv = $response->streamedContent();
    $queries = collect(DB::getQueryLog())->filter(
        fn (array $query): bool => str_starts_with($query['query'], 'select')
            && str_contains($query['query'], 'terms_acceptance'),
    );
    DB::disableQueryLog();

    expect($queries->count())->toBeGreaterThan(1)
        ->and($csv)->toContain($users->first()->public_id)
        ->and($csv)->toContain($users->last()->public_id);
});

it('memecah ekspor transaksi penyedia saat data melebihi satu chunk', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $baseOrder = makePaidOrder($user, $jasa);

    for ($i = 0; $i < 500; $i++) {
        $order = $baseOrder->replicate();
        $order->kode = sprintf('%06d', $i + 1000);
        $order->public_id = (string) Str::ulid();
        $order->save();
    }

    $this->actingAs($provider, 'sanctum');
    DB::enableQueryLog();

    $response = $this->get('/api/provider/orders/export');

    $response->assertOk();
    $csv = $response->streamedContent();
    $queries = collect(DB::getQueryLog())->filter(
        fn (array $query): bool => str_starts_with($query['query'], 'select')
            && (str_contains($query['query'], 'from "pesanan"') || str_contains($query['query'], 'from pesanan')),
    );
    DB::disableQueryLog();

    expect($queries->count())->toBeGreaterThan(1)
        ->and($csv)->toContain($baseOrder->kode);
});
