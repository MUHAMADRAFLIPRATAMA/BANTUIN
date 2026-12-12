<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\RefundType;
use App\Exceptions\BusinessException;
use App\Models\Escrow;
use App\Models\Pesanan;
use App\Models\Refund;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Escrow\EscrowService;
use App\Services\Escrow\LedgerService;
use Illuminate\Support\Facades\DB;

/**
 * Pengembalian dana melalui API gateway dengan pelacakan status
 * (FR-G09, FR-J05, FR-J08, BR-05, BR-06).
 */
final class RefundService
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly EscrowService $escrow,
        private readonly LedgerService $ledger,
        private readonly AuditLogger $audit,
    ) {}

    public function settleShortfall(Refund $refund, ?User $admin, ?string $note): Refund
    {
        if ($refund->kekurangan <= 0) {
            return $refund;
        }

        return DB::transaction(function () use ($refund, $admin, $note): Refund {
            $pesanan = $refund->pesanan;

            $this->ledger->unblock(
                $pesanan->penyedia_id,
                (int) $refund->kekurangan,
                $refund->public_id,
                $note ?? 'Kekurangan refund diselesaikan admin.',
            );

            $refund->forceFill(['kekurangan' => 0])->save();

            $this->audit->log('refund.tagihan_selesai', 'refund', $refund->id, null, ['catatan' => $note], $admin);

            return $refund;
        });
    }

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

        if ($transaksi->vendor === 'manual') {
            $resultStatus = RefundStatus::Berhasil;
            $resultReference = 'MANUAL-REFUND-'.$refund->public_id;
        } else {
            try {
                $result = $this->gateways->for($transaksi->vendor)->refund(
                    $transaksi->referensi_gateway,
                    $nominal,
                    $alasan,
                );

                $resultStatus = $result->status;
                $resultReference = $result->reference;
            } catch (\Throwable $exception) {
                $refund->forceFill(['status' => RefundStatus::Gagal])->save();
                $this->audit->log('refund.gagal', 'refund', $refund->id, null, ['error' => $exception->getMessage()], $admin);

                throw new BusinessException(
                    'Pengembalian dana gagal diproses oleh gateway. Coba lagi atau tangani manual.',
                    'REFUND_GATEWAY_FAILED',
                    502,
                );
            }
        }

        DB::transaction(function () use ($refund, $resultStatus, $resultReference, $pesanan, $nominal, $kompensasiPenyedia, $admin, $jenis): void {
            $refund->forceFill([
                'status' => $resultStatus,
                'referensi_gateway' => $resultReference,
            ])->save();

            if ($resultStatus !== RefundStatus::Berhasil) {
                return;
            }

            $escrow = Escrow::query()->where('pesanan_id', $pesanan->id)->first();
            $netHeld = $escrow === null ? 0 : $this->escrow->netToProvider($escrow, $pesanan);
            $shortfall = max(0, $nominal - $netHeld);

            $this->escrow->settleCancellation($pesanan, $nominal, $kompensasiPenyedia, $admin);

            if ($shortfall > 0) {
                $refund->forceFill(['kekurangan' => $shortfall])->save();
                $this->ledger->block(
                    $pesanan->penyedia_id,
                    $shortfall,
                    $refund->public_id,
                    'Kekurangan refund ditagihkan sebelum pencairan berikutnya.',
                    false,
                );
            }

            if ($jenis === RefundType::Penuh && $pesanan->transaksi !== null) {
                $pesanan->transaksi->forceFill(['status' => PaymentStatus::Dikembalikan])->save();
            }

            $this->audit->log('refund.berhasil', 'refund', $refund->id, null, [
                'nominal' => $nominal,
                'referensi' => $resultReference,
                'kekurangan' => $shortfall,
            ], $admin);
        });

        return $refund->fresh();
    }
}
