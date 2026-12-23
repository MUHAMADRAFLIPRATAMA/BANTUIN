<?php

declare(strict_types=1);

use App\Enums\ConversationStatus;
use App\Models\Percakapan;
use App\Models\Pesan;

it(' membatasi riwayat chat dan melanjutkan dengan cursor', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);
    $conversation = Percakapan::query()->firstOrCreate(
        ['pesanan_id' => $pesanan->id],
        ['status' => ConversationStatus::Aktif],
    );

    for ($i = 0; $i < 101; $i++) {
        Pesan::create([
            'percakapan_id' => $conversation->id,
            'pengirim_id' => $provider->id,
            'isi' => 'Pesan '.$i,
        ]);
    }

    $this->actingAs($user, 'sanctum');

    $first = $this->getJson('/api/orders/'.$pesanan->public_id.'/messages?limit=100');

    $first->assertOk()
        ->assertJsonCount(100, 'data')
        ->assertJsonPath('meta.has_more', true);

    $second = $this->getJson('/api/orders/'.$pesanan->public_id.'/messages?'.http_build_query([
        'after_id' => $first->json('meta.next_after_id'),
        'limit' => 100,
    ]));

    $second->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.has_more', false);
});

it('menolak limit chat di atas batas', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);
    $pesanan = makePaidOrder($user, $jasa);
    $this->actingAs($user, 'sanctum');

    $this->getJson('/api/orders/'.$pesanan->public_id.'/messages?limit=101')
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');
});
