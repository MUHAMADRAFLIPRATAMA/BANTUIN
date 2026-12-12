<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MeetingPointRequest;
use App\Http\Requests\Admin\ZoneRequest;
use App\Http\Resources\TitikTemuResource;
use App\Http\Resources\ZonaLayananResource;
use App\Models\TitikTemu;
use App\Models\User;
use App\Models\ZonaLayanan;
use App\Services\AuditLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ZoneController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): JsonResponse
    {
        $items = ZonaLayanan::query()->with('titikTemu')->orderBy('nama')->get();

        return ApiResponse::success(ZonaLayananResource::collection($items)->resolve(), 'Daftar zona layanan.');
    }

    public function store(ZoneRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $zona = ZonaLayanan::create([
            'nama' => (string) $request->string('nama'),
            'tipe' => (string) ($request->input('tipe') ?? 'kampus'),
            'pusat_lat' => (float) $request->input('pusat_lat'),
            'pusat_lng' => (float) $request->input('pusat_lng'),
            'radius_m' => (int) $request->input('radius_m'),
            'aktif' => (bool) ($request->input('aktif') ?? true),
        ]);

        $this->audit->log('zona.buat', 'zona_layanan', $zona->id, null, $zona->only(['nama', 'radius_m', 'aktif']), $admin);

        return ApiResponse::created((new ZonaLayananResource($zona))->resolve(), 'Zona layanan dibuat.');
    }

    public function update(ZoneRequest $request, ZonaLayanan $zona): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $before = $zona->only(['nama', 'tipe', 'pusat_lat', 'pusat_lng', 'radius_m', 'aktif']);

        $zona->fill($request->safe()->only(['nama', 'tipe', 'pusat_lat', 'pusat_lng', 'radius_m', 'aktif']))->save();

        $this->audit->log('zona.ubah', 'zona_layanan', $zona->id, $before, $zona->only(['nama', 'radius_m', 'aktif']), $admin);

        return ApiResponse::success((new ZonaLayananResource($zona->load('titikTemu')))->resolve(), 'Zona layanan diperbarui.');
    }

    public function destroy(Request $request, ZonaLayanan $zona): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $zona->forceFill(['aktif' => false])->save();

        $this->audit->log('zona.nonaktifkan', 'zona_layanan', $zona->id, ['aktif' => true], ['aktif' => false], $admin);

        return ApiResponse::success(null, 'Zona layanan dinonaktifkan.');
    }

    public function storeMeetingPoint(MeetingPointRequest $request, ZonaLayanan $zona): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $titik = TitikTemu::create([
            'zona_id' => $zona->id,
            'nama' => (string) $request->string('nama'),
            'alamat' => $request->input('alamat'),
            'lat' => (float) $request->input('lat'),
            'lng' => (float) $request->input('lng'),
            'aktif' => (bool) ($request->input('aktif') ?? true),
        ]);

        $this->audit->log('titik_temu.buat', 'titik_temu', $titik->id, null, $titik->only(['nama', 'aktif']), $admin);

        return ApiResponse::created((new TitikTemuResource($titik))->resolve(), 'Titik temu dibuat.');
    }

    public function updateMeetingPoint(MeetingPointRequest $request, TitikTemu $titikTemu): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $before = $titikTemu->only(['nama', 'alamat', 'lat', 'lng', 'aktif']);

        $titikTemu->fill($request->safe()->only(['nama', 'alamat', 'lat', 'lng', 'aktif']))->save();

        $this->audit->log('titik_temu.ubah', 'titik_temu', $titikTemu->id, $before, $titikTemu->only(['nama', 'aktif']), $admin);

        return ApiResponse::success((new TitikTemuResource($titikTemu))->resolve(), 'Titik temu diperbarui.');
    }

    public function destroyMeetingPoint(Request $request, TitikTemu $titikTemu): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $titikTemu->forceFill(['aktif' => false])->save();

        $this->audit->log('titik_temu.nonaktifkan', 'titik_temu', $titikTemu->id, ['aktif' => true], ['aktif' => false], $admin);

        return ApiResponse::success(null, 'Titik temu dinonaktifkan.');
    }
}
