<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Requests\StoreOfferRequest;
use App\Http\Resources\PenawaranResource;
use App\Http\Resources\PermintaanResource;
use App\Models\PermintaanJasa;
use App\Models\User;
use App\Services\Requests\OfferService;
use App\Services\Requests\ServiceRequestService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderOfferController extends Controller
{
    public function __construct(
        private readonly ServiceRequestService $requests,
        private readonly OfferService $offers,
    ) {}

    public function availableRequests(Request $request): JsonResponse
    {
        /** @var User $provider */
        $provider = $request->user();

        $filters = $request->validate([
            'kategori' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return ApiResponse::paginatedCollection(
            $this->requests->availableForProvider($provider, $filters),
            PermintaanResource::class,
            'Permintaan jasa yang sesuai dengan layanan Anda.',
        );
    }

    public function storeOffer(StoreOfferRequest $request, PermintaanJasa $permintaan): JsonResponse
    {
        /** @var User $provider */
        $provider = $request->user();

        $penawaran = $this->offers->submit($permintaan, $provider, [
            'harga' => (int) $request->input('harga'),
            'durasi_menit' => (int) $request->input('durasi_menit'),
            'catatan' => $request->input('catatan'),
        ]);

        $penawaran->load(['penyedia.penyediaProfil', 'permintaan']);

        return ApiResponse::created((new PenawaranResource($penawaran))->resolve(), 'Penawaran terkirim.');
    }

    public function myOffers(Request $request): JsonResponse
    {
        /** @var User $provider */
        $provider = $request->user();

        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return ApiResponse::paginatedCollection(
            $this->offers->mine($provider, (int) ($filters['per_page'] ?? 20)),
            PenawaranResource::class,
            'Penawaran saya.',
        );
    }
}
