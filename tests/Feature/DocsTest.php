<?php

declare(strict_types=1);

it('menyajikan dokumentasi OpenAPI 3', function (): void {
    $response = $this->get('/docs/api.json');

    $response->assertOk();

    $payload = $response->json();

    expect($payload)->toHaveKey('openapi')
        ->and($payload['openapi'])->toStartWith('3.');
});
