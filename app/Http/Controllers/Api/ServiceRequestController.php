<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Requests\AcceptOfferRequest;
use App\Http\Requests\Requests\CloseServiceRequestRequest;
use App\Http\Requests\Requests\StoreServiceRequestRequest;
use App\Http\Resources\PenawaranResource;
use App\Http\Resources\PermintaanResource;
use App\Http\Resources\PesananDetailResource;
use App\Models\Penawaran;
use App\Models\PermintaanJasa;
use App\Models\User;
use App\Services\Orders\OrderService;
use App\Services\Requests\OfferService;
use App\Services\Requests\ServiceRequestService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceRequestController extends Controller
{
    public function __construct(
        private readonly ServiceRequestService $requests,
        private readonly OfferService $offers,
        private readonly OrderService $orders,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return ApiResponse::paginatedCollection(
            $this->requests->mine($user, (int) ($filters['per_page'] ?? 20)),
            PermintaanResource::class,
            'Permintaan jasa saya.',
        );
    }

    public function store(StoreServiceRequestRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $permintaan = $this->requests->create($user, [
            'judul' => (string) $request->string('judul'),
            'deskripsi' => (string) $request->string('deskripsi'),
            'kategori_id' => (string) $request->string('kategori_id'),
            'anggaran' => $request->input('anggaran'),
            'tenggat' => (string) $request->string('tenggat'),
            'titik_temu_id' => $request->input('titik_temu_id'),
            'lokasi' => $request->input('lokasi'),
        ], $request->file('foto', []));

        return ApiResponse::created(
            (new PermintaanResource($permintaan->load(['kategori', 'titikTemu', 'foto'])))->resolve(),
            'Permintaan jasa dibuat dan tayang kepada penyedia terkait.',
        );
    }

    public function show(Request $request, PermintaanJasa $permintaan): JsonResponse
    {
        $this->authorize('view', $permintaan);

        $permintaan->load(['kategori', 'titikTemu', 'foto'])->loadCount('penawaran');

        return ApiResponse::success((new PermintaanResource($permintaan))->resolve(), 'Detail permintaan jasa.');
    }

    public function close(CloseServiceRequestRequest $request, PermintaanJasa $permintaan): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $permintaan = $this->requests->close($permintaan, $user, $request->input('alasan'));

        return ApiResponse::success(
            (new PermintaanResource($permintaan->load(['kategori', 'titikTemu'])))->resolve(),
            'Permintaan ditutup.',
        );
    }

    public function offers(Request $request, PermintaanJasa $permintaan): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return ApiResponse::paginatedCollection(
            $this->offers->forRequest($permintaan, $user, (int) ($filters['per_page'] ?? 20)),
            PenawaranResource::class,
            'Daftar penawaran.',
        );
    }

    public function accept(AcceptOfferRequest $request, PermintaanJasa $permintaan, Penawaran $penawaran): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($penawaran->permintaan_id !== $permintaan->id) {
            return ApiResponse::error('Penawaran tidak ditemukan pada permintaan ini.', 404, 'NOT_FOUND');
        }

        $pesanan = $this->orders->createFromOffer($user, $penawaran, [
            'jadwal_mulai' => (string) $request->string('jadwal_mulai'),
            'catatan' => $request->input('catatan'),
        ]);

        $pesanan->load([
            'jasa',
            'penyedia.penyediaProfil',
            'user',
            'titikTemu',
            'opsi',
            'foto',
            'log',
            'perubahanJadwals.pengaju',
            'ulasan.penulis',
            'sengketa.pengaju',
            'sengketa.bukti',
        ]);

        return ApiResponse::created((new PesananDetailResource($pesanan))->resolve(), 'Penawaran diterima dan pesanan dibuat.');
    }
}
