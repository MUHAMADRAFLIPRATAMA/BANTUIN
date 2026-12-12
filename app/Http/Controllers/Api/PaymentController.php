<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Resources\TransaksiPembayaranResource;
use App\Models\Pesanan;
use App\Models\TransaksiPembayaran;
use App\Services\Payment\Adapters\SandboxGatewayAdapter;
use App\Services\Payment\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function methods(): JsonResponse
    {
        return ApiResponse::success([
            'methods' => array_map(
                static fn (PaymentMethod $method): array => [
                    'value' => $method->value,
                    'label' => $method->label(),
                ],
                $this->payments->methods(),
            ),
        ], 'Metode pembayaran aktif.');
    }

    public function create(StorePaymentRequest $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('view', $pesanan);

        $transaksi = $this->payments->createForOrder(
            $pesanan,
            $request->user(),
            PaymentMethod::from((string) $request->string('metode')),
        );

        return ApiResponse::created(
            (new TransaksiPembayaranResource($transaksi))->resolve(),
            'Transaksi pembayaran dibuat. Selesaikan pembayaran sebelum batas waktu.',
        );
    }

    public function status(Request $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('view', $pesanan);

        $transaksi = TransaksiPembayaran::query()
            ->where('pesanan_id', $pesanan->id)
            ->orderByDesc('id')
            ->first();

        if ($transaksi === null) {
            return ApiResponse::error('Belum ada transaksi pembayaran.', 404, 'NOT_FOUND');
        }

        return ApiResponse::success(
            (new TransaksiPembayaranResource($transaksi))->resolve(),
            'Status pembayaran pesanan.',
        );
    }

    public function webhook(Request $request, string $vendor): JsonResponse
    {
        /** @var array<string, string> $headers */
        $headers = array_map(
            static fn (array $values): string => (string) ($values[0] ?? ''),
            $request->headers->all(),
        );

        $this->payments->handleWebhook($vendor, $headers, $request->getContent(), $request->ip());

        return response()->json(['received' => true]);
    }

    public function sandboxPay(string $reference): JsonResponse
    {
        abort_if(app()->environment('production'), 404);

        /** @var SandboxGatewayAdapter $adapter */
        $adapter = app(SandboxGatewayAdapter::class);
        $adapter->markPaid($reference);

        $payload = $adapter->signedWebhookPayload($reference, 'BERHASIL');

        $this->payments->handleWebhook('sandbox', $payload['headers'], $payload['body'], '127.0.0.1');

        return ApiResponse::success(null, 'Pembayaran sandbox disimulasikan berhasil.');
    }
}
