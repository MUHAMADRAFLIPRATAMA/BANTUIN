<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\PayoutStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectPayoutRequest;
use App\Http\Resources\PayoutResource;
use App\Models\Payout;
use App\Models\User;
use App\Services\Payment\PayoutService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayoutController extends Controller
{
    public function __construct(private readonly PayoutService $payouts) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_map(
                static fn (PayoutStatus $status): string => $status->value,
                PayoutStatus::cases(),
            ))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Payout::query()
            ->with(['rekening', 'penyedia'])
            ->orderBy('status')
            ->orderByDesc('id');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, PayoutResource::class, 'Antrean pencairan dana.');
    }

    public function approve(Request $request, Payout $payout): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $payout = $this->payouts->approve($payout, $admin);

        return ApiResponse::success(
            (new PayoutResource($payout->load(['rekening', 'penyedia'])))->resolve(),
            'Pencairan dana diproses.',
        );
    }

    public function reject(RejectPayoutRequest $request, Payout $payout): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $payout = $this->payouts->reject($payout, $admin, (string) $request->string('catatan'));

        return ApiResponse::success(
            (new PayoutResource($payout->load(['rekening', 'penyedia'])))->resolve(),
            'Pencairan dana ditolak dan saldo dikembalikan.',
        );
    }
}
