<?php

declare(strict_types=1);

namespace App\Services\Escrow;

use App\Enums\EscrowStatus;
use App\Enums\MdrBearer;
use App\Enums\MutasiTipe;
use App\Exceptions\BusinessException;
use App\Models\Escrow;
use App\Models\Pesanan;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;

/**
 * Penahanan, pelepasan, pembekuan, dan pengembalian dana escrow
 * (FR-G08, BR-03, BR-08, BR-16, NFR-20).
 */
final class EscrowService
{
    public function __construct(
        private readonly LedgerService $ledger,
        private readonly AuditLogger $audit,
    ) {}

    public function hold(TransaksiPembayaran $transaksi, Pesanan $pesanan): Escrow
    {
        return DB::transaction(function () use ($transaksi, $pesanan): Escrow {
            $existing = Escrow::query()->where('pesanan_id', $pesanan->id)->first();

            if ($existing !== null) {
                return $existing;
            }

            $commissionBase = $pesanan->total + $pesanan->diskon;
            $komisi = Rupiah::percentOf($commissionBase, (float) $pesanan->komisi_persen);

            $escrow = Escrow::create([
                'pesanan_id' => $pesanan->id,
                'transaksi_id' => $transaksi->id,
                'nominal_ditahan' => $pesanan->total,
                'komisi' => $komisi,
                'nominal_dilepas' => 0,
                'status' => EscrowStatus::Ditahan,
            ]);

            $this->ledger->addHeld(
                $pesanan->penyedia_id,
                $this->netToProvider($escrow, $pesanan),
                MutasiTipe::KreditEscrow,
                $escrow->public_id,
                'Dana escrow pesanan '.$pesanan->kode,
            );

            $this->audit->log('escrow.tahan', 'escrow', $escrow->id, null, [
                'nominal_ditahan' => $escrow->nominal_ditahan,
                'komisi' => $escrow->komisi,
            ]);

            return $escrow;
        });
    }

    public function release(Pesanan $pesanan, ?User $actor = null): Escrow
    {
        return DB::transaction(function () use ($pesanan, $actor): Escrow {
            /** @var Escrow $escrow */
            $escrow = Escrow::query()->where('pesanan_id', $pesanan->id)->lockForUpdate()->firstOrFail();

            if ($escrow->status === EscrowStatus::Dilepas) {
                return $escrow;
            }

            if ($escrow->status !== EscrowStatus::Ditahan) {
                throw new BusinessException(
                    'Escrow tidak dapat dilepas pada status '.$escrow->status->value.'.',
                    'ESCROW_NOT_RELEASABLE',
                    422,
                );
            }

            $net = $this->netToProvider($escrow, $pesanan);

            $this->ledger->moveHeldToAvailable(
                $pesanan->penyedia_id,
                $net,
                MutasiTipe::PelepasanEscrow,
                $escrow->public_id,
                'Pelepasan escrow pesanan '.$pesanan->kode,
            );

            $escrow->forceFill([
                'status' => EscrowStatus::Dilepas,
                'nominal_dilepas' => $net,
                'dilepas_pada' => now(),
            ])->save();

            $this->audit->log('escrow.lepas', 'escrow', $escrow->id, ['status' => 'DITAHAN'], ['status' => 'DILEPAS', 'nominal_dilepas' => $net], $actor);

            return $escrow;
        });
    }

    public function freeze(Pesanan $pesanan, string $reason, ?User $actor = null): Escrow
    {
        return DB::transaction(function () use ($pesanan, $reason, $actor): Escrow {
            /** @var Escrow $escrow */
            $escrow = Escrow::query()->where('pesanan_id', $pesanan->id)->lockForUpdate()->firstOrFail();

            if ($escrow->status === EscrowStatus::Ditahan) {
                $escrow->forceFill([
                    'status' => EscrowStatus::Dibekukan,
                    'dibekukan_pada' => now(),
                ])->save();
            }

            $this->audit->log('escrow.bekukan', 'escrow', $escrow->id, ['status' => 'DITAHAN'], ['status' => 'DIBEKUKAN', 'alasan' => $reason], $actor);

            return $escrow;
        });
    }

    public function unfreeze(Pesanan $pesanan, ?User $actor = null): Escrow
    {
        return DB::transaction(function () use ($pesanan, $actor): Escrow {
            /** @var Escrow $escrow */
            $escrow = Escrow::query()->where('pesanan_id', $pesanan->id)->lockForUpdate()->firstOrFail();

            if ($escrow->status === EscrowStatus::Dibekukan) {
                $escrow->forceFill([
                    'status' => EscrowStatus::Ditahan,
                    'dibekukan_pada' => null,
                ])->save();

                $this->audit->log('escrow.lepas_bekukan', 'escrow', $escrow->id, ['status' => 'DIBEKUKAN'], ['status' => 'DITAHAN'], $actor);
            }

            return $escrow;
        });
    }

    public function settleCancellation(Pesanan $pesanan, int $refundAmount, int $compensation, ?User $actor = null): Escrow
    {
        return DB::transaction(function () use ($pesanan, $refundAmount, $compensation, $actor): Escrow {
            /** @var Escrow $escrow */
            $escrow = Escrow::query()->where('pesanan_id', $pesanan->id)->lockForUpdate()->firstOrFail();

            if ($escrow->status === EscrowStatus::Dikembalikan) {
                return $escrow;
            }

            $netHeld = $this->netToProvider($escrow, $pesanan);

            if ($netHeld > 0) {
                $this->ledger->reduceHeld(
                    $pesanan->penyedia_id,
                    $netHeld,
                    MutasiTipe::DebitRefund,
                    $escrow->public_id,
                    'Pengembalian dana pesanan '.$pesanan->kode,
                );
            }

            if ($compensation > 0) {
                $this->ledger->addAvailable(
                    $pesanan->penyedia_id,
                    $compensation,
                    MutasiTipe::KreditKompensasi,
                    $escrow->public_id,
                    'Kompensasi pembatalan pesanan '.$pesanan->kode,
                );
            }

            $escrow->forceFill([
                'status' => EscrowStatus::Dikembalikan,
                'nominal_dilepas' => $compensation,
                'dilepas_pada' => now(),
            ])->save();

            $this->audit->log('escrow.kembalikan', 'escrow', $escrow->id, null, [
                'refund' => $refundAmount,
                'kompensasi' => $compensation,
            ], $actor);

            return $escrow;
        });
    }

    public function netToProvider(Escrow $escrow, Pesanan $pesanan): int
    {
        $mdr = $pesanan->mdr_bearer === MdrBearer::Penyedia
            ? (int) ($pesanan->transaksi->biaya_mdr ?? 0)
            : 0;

        return max(0, $escrow->nominal_ditahan - $escrow->komisi - $mdr);
    }
}
