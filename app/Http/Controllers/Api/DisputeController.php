<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dispute\DisputeEvidenceRequest;
use App\Http\Requests\Dispute\StoreDisputeRequest;
use App\Http\Resources\SengketaBuktiResource;
use App\Http\Resources\SengketaResource;
use App\Models\Pesanan;
use App\Models\Sengketa;
use App\Models\User;
use App\Services\Dispute\DisputeService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DisputeController extends Controller
{
    public function __construct(private readonly DisputeService $disputes) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $paginator = Sengketa::query()
            ->with(['pesanan', 'pengaju', 'bukti'])
            ->where(function ($query) use ($user): void {
                $query->where('pengaju_id', $user->id)
                    ->orWhereHas('pesanan', fn ($pesanan) => $pesanan->where('user_id', $user->id)->orWhere('penyedia_id', $user->id));
            })
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, SengketaResource::class, 'Daftar sengketa saya.');
    }

    public function store(StoreDisputeRequest $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('view', $pesanan);

        /** @var User $user */
        $user = $request->user();

        $sengketa = $this->disputes->submit($pesanan, $user, [
            'alasan_kategori' => (string) $request->string('alasan_kategori'),
            'kronologi' => (string) $request->string('kronologi'),
        ], $request->file('bukti', []));

        return ApiResponse::created(
            (new SengketaResource($sengketa->load(['pesanan', 'pengaju', 'bukti'])))->resolve(),
            'Sengketa diajukan. Dana escrow dibekukan sampai keputusan admin.',
        );
    }

    public function show(Request $request, Sengketa $sengketa): JsonResponse
    {
        if (! $sengketa->pesanan->isParticipant($request->user()->id) && ! $request->user()->isAdmin()) {
            return ApiResponse::error('Sengketa tidak ditemukan.', 404, 'NOT_FOUND');
        }

        $sengketa->load(['pesanan', 'pengaju', 'bukti']);

        return ApiResponse::success((new SengketaResource($sengketa))->resolve(), 'Detail sengketa.');
    }

    public function addEvidence(DisputeEvidenceRequest $request, Sengketa $sengketa): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $bukti = $this->disputes->addEvidence(
            $sengketa,
            $user,
            $request->file('bukti'),
            $request->input('keterangan'),
        );

        return ApiResponse::created(
            (new SengketaBuktiResource($bukti))->resolve(),
            'Bukti sengketa ditambahkan.',
        );
    }
}
