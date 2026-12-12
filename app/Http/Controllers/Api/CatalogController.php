<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\KategoriResource;
use App\Http\Resources\TitikTemuResource;
use App\Http\Resources\ZonaLayananResource;
use App\Models\Kategori;
use App\Models\TitikTemu;
use App\Models\ZonaLayanan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function categories(): JsonResponse
    {
        $items = Kategori::query()
            ->where('aktif', true)
            ->withCount(['jasa as jumlah_jasa' => fn ($query) => $query->tampilPublik()])
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return ApiResponse::success(
            KategoriResource::collection($items)->resolve(),
            'Daftar kategori aktif.',
        );
    }

    public function zones(): JsonResponse
    {
        $items = ZonaLayanan::query()
            ->where('aktif', true)
            ->with(['titikTemu' => fn ($query) => $query->where('aktif', true)->orderBy('nama')])
            ->orderBy('nama')
            ->get();

        return ApiResponse::success(
            ZonaLayananResource::collection($items)->resolve(),
            'Daftar zona layanan aktif.',
        );
    }

    public function meetingPoints(Request $request): JsonResponse
    {
        $query = TitikTemu::query()
            ->where('aktif', true)
            ->with('zona')
            ->orderBy('nama');

        $zonaPublicId = $request->query('zona');

        if (is_string($zonaPublicId) && $zonaPublicId !== '') {
            $zona = ZonaLayanan::query()->where('public_id', $zonaPublicId)->first();

            if ($zona === null) {
                return ApiResponse::success([], 'Zona tidak ditemukan.');
            }

            $query->where('zona_id', $zona->id);
        }

        return ApiResponse::success(
            TitikTemuResource::collection($query->get())->resolve(),
            'Daftar titik temu aktif.',
        );
    }
}
