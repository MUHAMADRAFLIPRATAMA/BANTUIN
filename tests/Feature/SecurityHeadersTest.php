<?php

declare(strict_types=1);
use Illuminate\Support\Facades\Route;

it('mengirim header keamanan pada respons API', function (): void {
    $response = $this->getJson('/api/v1/health');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeader('Cross-Origin-Embedder-Policy', 'credentialless')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
});

it('menyembunyikan stack trace pada galat server', function (): void {
    Route::get('/api/boom-test', function (): void {
        throw new RuntimeException('rahasia internal');
    });

    $response = $this->getJson('/api/boom-test');

    $response->assertStatus(500)
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'SERVER_ERROR');

    expect($response->json('message'))->not->toContain('rahasia internal');
});

it('mengembalikan 404 dengan amplop JSON yang konsisten', function (): void {
    $response = $this->getJson('/api/tidak-ada');

    $response->assertNotFound()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'NOT_FOUND');
});
