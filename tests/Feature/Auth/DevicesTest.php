<?php

declare(strict_types=1);

use App\Models\User;

it('menampilkan daftar perangkat aktif', function (): void {
    $user = makeUser();
    $user->createToken('HP Android');
    $user->createToken('Laptop');
    $this->actingAs($user, 'sanctum');

    $this->getJson('/api/devices')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('mengeluarkan perangkat tertentu', function (): void {
    $user = makeUser();
    $token = $user->createToken('Laptop');
    $this->actingAs($user, 'sanctum');

    $this->deleteJson('/api/devices/'.$token->accessToken->id)
        ->assertOk();

    expect($user->tokens()->count())->toBe(0);
});

it('tidak dapat mengeluarkan perangkat milik pengguna lain', function (): void {
    $other = makeUser();
    $otherToken = $other->createToken('Laptop');

    $user = makeUser();
    $this->actingAs($user, 'sanctum');

    $this->deleteJson('/api/devices/'.$otherToken->accessToken->id)
        ->assertStatus(404);

    expect($other->tokens()->count())->toBe(1);
});

it('mengeluarkan seluruh perangkat', function (): void {
    $user = makeUser();
    $user->createToken('HP');
    $user->createToken('Laptop');
    $this->actingAs($user, 'sanctum');

    $this->postJson('/api/auth/logout-all')->assertOk();

    expect(User::query()->whereKey($user->id)->first()->tokens()->count())->toBe(0);
});
