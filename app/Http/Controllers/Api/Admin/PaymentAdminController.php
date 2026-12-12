<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ManualPaymentRequest;
use App\Http\Requests\Admin\ResolveReconciliationRequest;
use App\Http\Requests\Admin\RunReconciliationRequest;
use App\Http\Resources\RekonsiliasiResource;
use App\Http\Resources\TransaksiPembayaranResource;
use App\Models\GatewayInsiden;
use App\Models\Pesanan;
use App\Models\Refund;
use App\Models\Rekonsiliasi;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\Payment\GatewayManager;
use App\Services\Payment\PaymentService;
use App\Services\Payment\ReconciliationService;
use App\Services\Payment\RefundService;
use App\Support\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentAdminController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly ReconciliationService $reconciliation,
        private readonly GatewayManager $gateways,
        private readonly RefundService $refunds,
    ) {}

    public function transactions(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_map(
                static fn (PaymentStatus $status): string => $status->value,
                PaymentStatus::cases(),
            ))],
            'vendor' => ['nullable', 'string', 'max:40'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = TransaksiPembayaran::query()
            ->with('pesanan')
            ->orderByDesc('id');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['vendor'])) {
            $query->where('vendor', $filters['vendor']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, TransaksiPembayaranResource::class, 'Daftar transaksi gateway.');
    }

    public function reconciliationIndex(): JsonResponse
    {
        $items = Rekonsiliasi::query()
            ->with('selisihItems')
            ->orderByDesc('tanggal')
            ->limit(60)
            ->get();

        return ApiResponse::success(RekonsiliasiResource::collection($items)->resolve(), 'Daftar rekonsiliasi.');
    }

    public function runReconciliation(RunReconciliationRequest $request): JsonResponse
    {
        $date = CarbonImmutable::parse((string) $request->string('tanggal'));

        $rekonsiliasi = $this->reconciliation->run($date, $request->input('vendor'));

        return ApiResponse::success(
            (new RekonsiliasiResource($rekonsiliasi->load('selisihItems')))->resolve(),
            'Rekonsiliasi dijalankan.',
        );
    }

    public function resolveReconciliation(ResolveReconciliationRequest $request, Rekonsiliasi $rekonsiliasi): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $rekonsiliasi = $this->reconciliation->resolve($rekonsiliasi, $admin, (string) $request->string('catatan'));

        return ApiResponse::success(
            (new RekonsiliasiResource($rekonsiliasi->load('selisihItems')))->resolve(),
            'Rekonsiliasi ditandai selesai.',
        );
    }

    public function manualPayment(ManualPaymentRequest $request, Pesanan $pesanan): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $transaksi = $this->payments->markPaidManually(
            $pesanan,
            $admin,
            (string) $request->string('referensi'),
            (string) $request->string('catatan'),
        );

        return ApiResponse::success(
            (new TransaksiPembayaranResource($transaksi->load('pesanan')))->resolve(),
            'Pembayaran manual (mode darurat) dicatat dengan jejak audit.',
        );
    }

    public function settleRefund(Request $request, Refund $refund): JsonResponse
    {
        $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);

        /** @var User $admin */
        $admin = $request->user();

        $refund = $this->refunds->settleShortfall($refund, $admin, $request->input('catatan'));

        return ApiResponse::success([
            'id' => $refund->public_id,
            'kekurangan' => (int) $refund->kekurangan,
        ], 'Kekurangan refund ditandai selesai.');
    }

    public function health(): JsonResponse
    {
        $adapter = $this->gateways->default();

        $incidents = GatewayInsiden::query()
            ->whereNull('selesai_pada')
            ->orderByDesc('terjadi_pada')
            ->limit(10)
            ->get();

        return ApiResponse::success([
            'vendor' => $adapter->name(),
            'sehat' => $adapter->health(),
            'insiden_terbuka' => $incidents->map(fn (GatewayInsiden $incident): array => [
                'tipe' => $incident->tipe,
                'pesan' => $incident->pesan,
                'terjadi_pada' => $incident->terjadi_pada?->toIso8601String(),
            ])->all(),
        ], 'Status kesehatan gateway.');
    }
}
