<?php

declare(strict_types=1);

it('menolak origin CORS yang tidak terdaftar', function (): void {
    $response = $this->call('OPTIONS', '/api/health', [], [], [], [
        'HTTP_ORIGIN' => 'https://evil.example',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
    ]);

    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBe('https://evil.example');
});

it('mengizinkan origin frontend yang terdaftar', function (): void {
    $origin = config('kampusjasa.security.allowed_origins')[0];

    $response = $this->call('OPTIONS', '/api/health', [], [], [], [
        'HTTP_ORIGIN' => $origin,
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
    ]);

    expect($response->headers->get('Access-Control-Allow-Origin'))->toBe($origin)
        ->and($response->headers->get('Access-Control-Allow-Credentials'))->toBeNull();
});

it('menolak method preflight yang tidak diizinkan', function (): void {
    $origin = config('kampusjasa.security.allowed_origins')[0];

    $response = $this->call('OPTIONS', '/api/health', [], [], [], [
        'HTTP_ORIGIN' => $origin,
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'TRACE',
    ]);

    expect($response->headers->get('Access-Control-Allow-Methods'))->not->toContain('TRACE');
});
