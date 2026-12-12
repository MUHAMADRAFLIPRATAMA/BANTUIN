<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PengumumanResource;
use App\Models\GatewayInsiden;
use App\Models\KontenStatis;
use App\Models\Pengumuman;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\Payment\GatewayManager;
use App\Support\ApiResponse;
use App\Support\Time;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Konten publik: FAQ/kebijakan, pengumuman, status layanan, dan formulir
 * bantuan (FR-L03, FR-L06, FR-K13, FR-K14).
 */
class PublicInfoController extends Controller
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly NotificationService $notifications,
    ) {}

    public function content(string $kunci): JsonResponse
    {
        $content = KontenStatis::query()->where('kunci', $kunci)->where('aktif', true)->first();

        if ($content === null) {
            return ApiResponse::error('Konten tidak ditemukan.', 404, 'NOT_FOUND');
        }

        return ApiResponse::success([
            'kunci' => $content->kunci,
            'judul' => $content->judul,
            'isi_markdown' => $content->isi_markdown,
            'versi' => (int) $content->versi,
            'diperbarui_pada' => Time::toApi($content->updated_at),
        ], 'Konten '.$content->judul.'.');
    }

    public function announcements(): JsonResponse
    {
        $items = Pengumuman::query()
            ->where('aktif', true)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return ApiResponse::success(PengumumanResource::collection($items)->resolve(), 'Pengumuman terbaru.');
    }

    public function status(): JsonResponse
    {
        $adapter = $this->gateways->default();

        $incidents = GatewayInsiden::query()
            ->whereNull('selesai_pada')
            ->orderByDesc('terjadi_pada')
            ->limit(10)
            ->get();

        return ApiResponse::success([
            'gateway' => [
                'vendor' => $adapter->name(),
                'sehat' => $adapter->health(),
            ],
            'gangguan_aktif' => $incidents->map(fn (GatewayInsiden $incident): array => [
                'tipe' => $incident->tipe,
                'pesan' => $incident->pesan,
                'terjadi_pada' => Time::toApi($incident->terjadi_pada),
            ])->all(),
            'waktu' => now()->toIso8601String(),
        ], 'Status layanan KampusJasa.');
    }

    public function helpContact(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'subjek' => ['required', 'string', 'max:160'],
            'pesan' => ['required', 'string', 'min:20', 'max:5000'],
        ]);

        $admins = User::query()->where('role_aktif', 'admin')->where('status', 'aktif')->get();

        foreach ($admins as $admin) {
            $this->notifications->notify(
                $admin,
                'bantuan',
                'Pesan Bantuan: '.$validated['subjek'],
                $validated['nama'].' ('.$validated['email'].'): '.$validated['pesan'],
            );
        }

        return ApiResponse::success(null, 'Pesan bantuan diterima. Admin akan menindaklanjuti pada hari kerja.');
    }
}
