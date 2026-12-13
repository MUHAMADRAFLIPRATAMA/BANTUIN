<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;

it('mencari lokasi melalui layanan geocoding', function (): void {
    Http::fake([
        'https://nominatim.openstreetmap.org/search*' => Http::response([
            [
                'display_name' => 'Jakarta, Indonesia',
                'lat' => '-6.2088',
                'lon' => '106.8456',
                'address' => ['city' => 'Jakarta'],
            ],
        ], 200),
    ]);

    $response = $this->getJson('/api/geocoding/search?q=Jakarta');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.display_name', 'Jakarta, Indonesia')
        ->assertJsonPath('data.0.lat', -6.2088)
        ->assertJsonPath('data.0.lng', 106.8456)
        ->assertJsonPath('data.0.address.city', 'Jakarta');

    Http::assertSent(fn ($request): bool => $request->url() === 'https://nominatim.openstreetmap.org/search?format=jsonv2&q=Jakarta&limit=5&addressdetails=1');
});

it('mencari alamat berdasarkan koordinat melalui layanan geocoding', function (): void {
    Http::fake([
        'https://nominatim.openstreetmap.org/reverse*' => Http::response([
            'display_name' => 'Jakarta, Indonesia',
            'lat' => '-6.2088',
            'lon' => '106.8456',
            'address' => ['city' => 'Jakarta'],
        ], 200),
    ]);

    $response = $this->getJson('/api/geocoding/reverse?lat=-6.2088&lng=106.8456');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.display_name', 'Jakarta, Indonesia')
        ->assertJsonPath('data.lat', -6.2088)
        ->assertJsonPath('data.lng', 106.8456)
        ->assertJsonPath('data.address.city', 'Jakarta');

    Http::assertSent(fn ($request): bool => $request->url() === 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=-6.2088&lon=106.8456&addressdetails=1');
});
