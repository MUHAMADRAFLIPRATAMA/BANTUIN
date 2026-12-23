<?php

declare(strict_types=1);

it('menyajikan health check pada prefix canonical dan legacy', function (string $prefix): void {
    $this->getJson($prefix.'/health')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'ok');
})->with([
    'canonical' => '/api/v1',
    'legacy' => '/api',
]);

it('memakai autentikasi yang sama pada prefix canonical dan legacy', function (string $prefix): void {
    $this->getJson($prefix.'/me')
        ->assertUnauthorized()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'UNAUTHENTICATED');
})->with([
    'canonical' => '/api/v1',
    'legacy' => '/api',
]);
