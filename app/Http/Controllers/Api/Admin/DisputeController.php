<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\DisputeDecision;
use App\Enums\DisputeStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecideDisputeRequest;
use App\Http\Resources\SengketaResource;
use App\Models\Sengketa;
use App\Models\User;
use App\Services\Dispute\DisputeService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DisputeController extends Controller
{
    public function __construct(private readonly DisputeService $disputes) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_map(
                static fn (DisputeStatus $status): string => $status->value,
                DisputeStatus::cases(),
            ))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Sengketa::query()
            ->with(['pesanan', 'pengaju'])
            ->orderBy('status')
            ->orderByDesc('id');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, SengketaResource::class, 'Antrean sengketa.');
    }

    public function show(Sengketa $sengketa): JsonResponse
    {
        $sengketa->load([
            'pesanan.user',
            'pesanan.penyedia.penyediaProfil',
            'pesanan.opsi',
            'pesanan.transaksi',
            'pesanan.escrow',
            'pesanan.log',
            'pengaju',
            'bukti',
        ]);

        return ApiResponse::success((new SengketaResource($sengketa))->resolve(), 'Detail sengketa.');
    }

    public function decide(DecideDisputeRequest $request, Sengketa $sengketa): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $sengketa = $this->disputes->decide(
            $sengketa,
            $admin,
            DisputeDecision::from((string) $request->string('keputusan')),
            $request->input('nominal') === null ? null : (int) $request->input('nominal'),
            (string) $request->string('catatan'),
        );

        return ApiResponse::success(
            (new SengketaResource($sengketa->fresh()->load(['pesanan', 'pengaju', 'bukti'])))->resolve(),
            'Keputusan sengketa dicatat dan pihak terkait diberi tahu.',
        );
    }
}
