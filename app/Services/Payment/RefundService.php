<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\RefundType;
use App\Exceptions\BusinessException;
use App\Models\Pesanan;
use App\Models\Refund;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Escrow\EscrowService;
use Illuminate\Support\Facades\DB;

/**
 * Pengembalian dana melalui API gateway dengan pelacakan status
 * (FR-G09, FR-J05, BR-05, BR-06).
 */
final class RefundService
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly EscrowService $escrow,
        private readonly AuditLogger $audit,
    ) {}

    public function refundOrder(
        Pesanan $pesanan,
        RefundType $jenis,
        int $nominal,
        string $alasan,
        int $kompensasiPenyedia = 0,
        ?User $admin = null,
    ): Refund {
        $transaksi = $pesanan->transaksi;

        if ($transaksi === null || $transaksi->status !== PaymentStatus::Berhasil) {
            throw new BusinessException(
                'Pesanan belum memiliki pembayaran berhasil yang dapat dikembalikan.',
                'REFUND_NOT_AVAILABLE',
                422,
            );
        }

        if ($nominal <= 0 || $nominal > $transaksi->nominal) {
            throw new BusinessException('Nominal pengembalian dana tidak valid.', 'INVALID_REFUND_AMOUNT', 422);
        }

        $refund = DB::transaction(fn (): Refund => Refund::create([
            'pesanan_id' => $pesanan->id,
            'transaksi_id' => $transaksi->id,
            'jenis' => $jenis,
            'nominal' => $nominal,
            'alasan' => $alasan,
            'status' => RefundStatus::Diminta,
            'diputus_oleh' => $admin?->id,
            'diputus_pada' => $admin === null ? null : now(),
        ]));

        try {
            $result = $this->gateways->default()->refund($transaksi->referensi_gateway, $nominal, $alasan);
        } catch (\Throwable $exception) {
            $refund->forceFill(['status' => RefundStatus::Gagal])->save();
            $this->audit->log('refund.gagal', 'refund', $refund->id, null, ['error' => $exception->getMessage()], $admin);

            throw new BusinessException(
                'Pengembalian dana gagal diproses oleh gateway. Coba lagi atau tangani manual.',
                'REFUND_GATEWAY_FAILED',
                502,
            );
        }

        DB::transaction(function () use ($refund, $result, $pesanan, $nominal, $kompensasiPenyedia, $admin, $jenis): void {
            $refund->forceFill([
                'status' => $result->status,
                'referensi_gateway' => $result->reference,
            ])->save();

            if ($result->status !== RefundStatus::Berhasil) {
                return;
            }

            $this->escrow->settleCancellation($pesanan, $nominal, $kompensasiPenyedia, $admin);

            if ($jenis === RefundType::Penuh && $pesanan->transaksi !== null) {
                $pesanan->transaksi->forceFill(['status' => PaymentStatus::Dikembalikan])->save();
            }

            $this->audit->log('refund.berhasil', 'refund', $refund->id, null, [
                'nominal' => $nominal,
                'referensi' => $result->reference,
            ], $admin);
        });

        return $refund->fresh();
    }
}
