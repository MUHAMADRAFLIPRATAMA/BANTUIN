<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class GeocodingService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(string $query): array
    {
        $key = 'geocoding:search:'.sha1(mb_strtolower(trim($query)));

        return Cache::remember($key, now()->addDay(), fn (): array => $this->requestList([
            'q' => trim($query),
            'limit' => 5,
            'addressdetails' => 1,
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    public function reverse(float $latitude, float $longitude): array
    {
        $key = 'geocoding:reverse:'.$latitude.':'.$longitude;

        return Cache::remember($key, now()->addDay(), fn (): array => $this->request([
            'lat' => $latitude,
            'lon' => $longitude,
            'addressdetails' => 1,
        ], true));
    }

    /**
     * @param  array<string, int|float|string>  $query
     * @return array<int, array<string, mixed>>
     */
    private function requestList(array $query): array
    {
        $payload = $this->request($query, false);

        return array_values(array_map(
            fn (array $location): array => $this->normalize($location),
            array_filter($payload, 'is_array'),
        ));
    }

    /**
     * @param  array<string, int|float|string>  $query
     * @return array<string, mixed>|array<int, array<string, mixed>>
     */
    private function request(array $query, bool $single = false): array
    {
        $response = Http::acceptJson()
            ->withUserAgent((string) config('services.geocoding.user_agent'))
            ->connectTimeout((int) config('services.geocoding.connect_timeout'))
            ->timeout((int) config('services.geocoding.timeout'))
            ->retry([200, 500], 0)
            ->get((string) config('services.geocoding.'.($single ? 'reverse_url' : 'search_url')), [
                'format' => 'jsonv2',
                ...$query,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Geocoding provider tidak tersedia.');
        }

        $payload = $response->json();

        if ($single) {
            if (! is_array($payload) || ! isset($payload['lat'], $payload['lon'])) {
                throw new RuntimeException('Lokasi tidak ditemukan.');
            }

            return $this->normalize($payload);
        }

        if (! is_array($payload)) {
            throw new RuntimeException('Respons geocoding tidak valid.');
        }

        return array_values(array_filter($payload, 'is_array'));
    }

    /**
     * @param  array<string, mixed>  $location
     * @return array<string, mixed>
     */
    private function normalize(array $location): array
    {
        return [
            'display_name' => $location['display_name'] ?? null,
            'lat' => isset($location['lat']) ? (float) $location['lat'] : null,
            'lng' => isset($location['lon']) ? (float) $location['lon'] : null,
            'address' => is_array($location['address'] ?? null) ? $location['address'] : [],
        ];
    }
}
