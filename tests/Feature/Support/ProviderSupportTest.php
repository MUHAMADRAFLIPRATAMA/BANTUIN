<?php

declare(strict_types=1);

use App\Models\Pelanggaran;

it('melaporkan percakapan ke antrean admin', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/orders/'.$pesanan->public_id.'/conversation/report', [
        'kategori' => 'pelecehan',
        'uraian' => 'Penyedia mengirim pesan yang tidak sopan dan melecehkan.',
    ])->assertCreated();

    $pelanggaran = Pelanggaran::query()->firstOrFail();

    expect($pelanggaran->user_id)->toBe($provider->id)
        ->and($pelanggaran->sumber)->toBe('laporan')
        ->and($pelanggaran->status)->toBe('menunggu');
});

it('mengekspor transaksi penyedia ke CSV', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = completePaidOrder($user, $provider, $jasa);

    $this->actingAs($provider, 'sanctum');

    $response = $this->get('/api/provider/orders/export');

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv')
        ->and($response->streamedContent())->toContain($pesanan->kode);
});

it('menampilkan halaman status layanan publik', function (): void {
    $this->getJson('/api/status')
        ->assertOk()
        ->assertJsonPath('data.gateway.sehat', true);
});
