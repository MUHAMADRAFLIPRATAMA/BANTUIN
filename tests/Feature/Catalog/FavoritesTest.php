<?php

declare(strict_types=1);

use App\Models\Jasa;

it('menyimpan dan menghapus jasa favorit', function (): void {
    $user = makeUser();
    $provider = makeProvider();
    $jasa = makeService($provider);

    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/favorites/'.$jasa->public_id)->assertOk();
    $this->getJson('/api/favorites')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $jasa->public_id);

    $this->deleteJson('/api/favorites/'.$jasa->public_id)->assertOk();
    $this->getJson('/api/favorites')->assertOk()->assertJsonCount(0, 'data');
});

it('tidak mencampur favorit antar pengguna', function (): void {
    $provider = makeProvider();
    $jasa = makeService($provider);
    $first = makeUser();
    $second = makeUser();

    $this->actingAs($first, 'sanctum');
    $this->postJson('/api/favorites/'.$jasa->public_id)->assertOk();

    $this->actingAs($second, 'sanctum');
    $this->getJson('/api/favorites')->assertOk()->assertJsonCount(0, 'data');

    expect(Jasa::query()->count())->toBe(1);
});
