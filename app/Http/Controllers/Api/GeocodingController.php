<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeocodingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class GeocodingController extends Controller
{
    public function __construct(private readonly GeocodingService $geocoding) {}

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        try {
            return ApiResponse::success(
                $this->geocoding->search($validated['q']),
                'Hasil pencarian lokasi.',
            );
        } catch (RuntimeException) {
            return ApiResponse::error('Layanan geocoding sedang tidak tersedia.', 503, 'GEOCODING_UNAVAILABLE');
        }
    }

    public function reverse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            return ApiResponse::success(
                $this->geocoding->reverse((float) $validated['lat'], (float) $validated['lng']),
                'Alamat lokasi ditemukan.',
            );
        } catch (RuntimeException) {
            return ApiResponse::error('Layanan geocoding sedang tidak tersedia.', 503, 'GEOCODING_UNAVAILABLE');
        }
    }
}
