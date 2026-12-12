<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePayoutRequest;
use App\Http\Resources\MutasiSaldoResource;
use App\Http\Resources\PayoutResource;
use App\Models\Payout;
use App\Models\RekeningPenyedia;
use App\Models\User;
use App\Services\Escrow\LedgerService;
use App\Services\Payment\PayoutService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayoutController extends Controller
{
    public function __construct(
        private readonly PayoutService $payouts,
        private readonly LedgerService $ledger,
    ) {}

    public function balance(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $account = $this->ledger->account($user->id);

        $mutasi = $account->mutasi()->limit(50)->get();

        return ApiResponse::success([
            'saldo_tersedia' => $account->saldo_tersedia,
            'saldo_tertahan' => $account->saldo_tertahan,
            'saldo_diblokir' => $account->saldo_diblokir,
            'mutasi' => MutasiSaldoResource::collection($mutasi)->resolve(),
        ], 'Saldo dan mutasi penyedia.');
    }

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $items = Payout::query()
            ->with('rekening')
            ->where('penyedia_id', $user->id)
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(PayoutResource::collection($items)->resolve(), 'Riwayat pencairan dana.');
    }

    public function store(StorePayoutRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $rekening = RekeningPenyedia::query()
            ->where('public_id', (string) $request->string('rekening_id'))
            ->firstOrFail();

        $payout = $this->payouts->request($user, $rekening, (int) $request->input('nominal'));

        return ApiResponse::created(
            (new PayoutResource($payout->load('rekening')))->resolve(),
            $payout->status->value === 'MENUNGGU'
                ? 'Pengajuan pencairan dikirim dan menunggu persetujuan admin.'
                : 'Pencairan diproses.',
        );
    }
}
