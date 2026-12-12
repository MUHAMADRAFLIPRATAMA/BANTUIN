<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\EscrowStatus;
use App\Enums\MutasiTipe;
use App\Enums\PayoutStatus;
use App\Exceptions\BusinessException;
use App\Models\Escrow;
use App\Models\Payout;
use App\Models\Refund;
use App\Models\RekeningPenyedia;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Escrow\LedgerService;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;

/**
 * Pencairan saldo penyedia via disbursement gateway dengan antrean persetujuan
 * admin dan pemeriksaan kecocokan nama rekening (FR-G10, FR-G18, BR-09).
 */
final class PayoutService
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly LedgerService $ledger,
        private readonly AuditLogger $audit,
    ) {}

    public function request(User $provider, RekeningPenyedia $rekening, int $nominal): Payout
    {
        if ($rekening->penyedia_id !== $provider->id) {
            throw BusinessException::forbidden('Rekening bukan milik Anda.');
        }

        if (! $rekening->aktif || ! $rekening->dikonfirmasi_admin || ! $rekening->status_cocok->canReceivePayout()) {
            throw new BusinessException(
                'Rekening pencairan belum aktif atau belum dikonfirmasi admin.',
                'BANK_ACCOUNT_NOT_READY',
                422,
            );
        }

        $minimum = (int) Settings::get('platform.min_payout', 50000);

        if ($nominal < $minimum) {
            throw new BusinessException(
                'Pencairan minimal Rp'.number_format($minimum, 0, ',', '.').'.',
                'PAYOUT_BELOW_MINIMUM',
                422,
            );
        }

        $this->assertNoActiveEscrow($provider);
        $this->assertNoOutstandingRefundDebt($provider);

        $account = $this->ledger->account($provider->id);

        if ($account->saldo_tersedia < $nominal) {
            throw new BusinessException('Saldo tersedia tidak mencukupi.', 'INSUFFICIENT_BALANCE', 422);
        }

        $requiresApproval = (bool) Settings::get('platform.payout_requires_admin_approval', true);

        $payout = DB::transaction(function () use ($provider, $rekening, $nominal, $requiresApproval): Payout {
            $this->ledger->debitAvailable(
                $provider->id,
                $nominal,
                MutasiTipe::DebitPayout,
                'payout:'.$provider->id.':'.now()->timestamp,
                'Pengajuan pencairan dana',
            );

            $payout = Payout::create([
                'penyedia_id' => $provider->id,
                'rekening_id' => $rekening->id,
                'nominal' => $nominal,
                'status' => $requiresApproval ? PayoutStatus::Menunggu : PayoutStatus::Disetujui,
            ]);

            $this->audit->log('payout.ajukan', 'payout', $payout->id, null, ['nominal' => $nominal], $provider);

            return $payout;
        });

        if (! $requiresApproval) {
            $this->process($payout);
        }

        return $payout->fresh();
    }

    public function approve(Payout $payout, User $admin): Payout
    {
        if ($payout->status !== PayoutStatus::Menunggu) {
            throw new BusinessException('Payout tidak dalam status menunggu persetujuan.', 'INVALID_STATUS', 422);
        }

        $payout->forceFill([
            'status' => PayoutStatus::Disetujui,
            'diproses_oleh' => $admin->id,
        ])->save();

        $this->audit->log('payout.setujui', 'payout', $payout->id, null, null, $admin);

        return $this->process($payout);
    }

    public function reject(Payout $payout, User $admin, ?string $note): Payout
    {
        if (! in_array($payout->status, [PayoutStatus::Menunggu, PayoutStatus::Disetujui], true)) {
            throw new BusinessException('Payout tidak dapat ditolak pada status ini.', 'INVALID_STATUS', 422);
        }

        return DB::transaction(function () use ($payout, $admin, $note): Payout {
            $payout->forceFill([
                'status' => PayoutStatus::Ditolak,
                'diproses_oleh' => $admin->id,
                'diproses_pada' => now(),
                'catatan' => $note,
            ])->save();

            $this->ledger->addAvailable(
                $payout->penyedia_id,
                $payout->nominal,
                MutasiTipe::BatalPayout,
                $payout->public_id,
                'Payout ditolak: '.($note ?? '-'),
            );

            $this->audit->log('payout.tolak', 'payout', $payout->id, null, ['catatan' => $note], $admin);

            return $payout;
        });
    }

    public function process(Payout $payout): Payout
    {
        if ($payout->status === PayoutStatus::Berhasil || $payout->status === PayoutStatus::Gagal) {
            return $payout;
        }

        $payout->forceFill([
            'status' => PayoutStatus::Diproses,
            'diproses_pada' => now(),
        ])->save();

        $rekening = $payout->rekening;

        try {
            $result = $this->gateways->default()->disburse($payout->public_id, $payout->nominal, [
                'bank' => $rekening->bank,
                'nomor' => (string) $rekening->nomor,
                'nama_pemilik' => $rekening->nama_pemilik,
            ]);
        } catch (\Throwable $exception) {
            return $this->markFailed($payout, $exception->getMessage());
        }

        if ($result->status !== PayoutStatus::Berhasil) {
            return $this->markFailed($payout, 'Gateway menolak pencairan.');
        }

        $payout->forceFill([
            'status' => PayoutStatus::Berhasil,
            'referensi_gateway' => $result->reference,
            'diproses_pada' => now(),
        ])->save();

        $this->audit->log('payout.berhasil', 'payout', $payout->id, null, ['referensi' => $result->reference]);

        return $payout;
    }

    private function markFailed(Payout $payout, string $message): Payout
    {
        DB::transaction(function () use ($payout, $message): void {
            $payout->forceFill([
                'status' => PayoutStatus::Gagal,
                'catatan' => $message,
                'diproses_pada' => now(),
            ])->save();

            $this->ledger->addAvailable(
                $payout->penyedia_id,
                $payout->nominal,
                MutasiTipe::BatalPayout,
                $payout->public_id,
                'Payout gagal: '.$message,
            );

            $this->audit->log('payout.gagal', 'payout', $payout->id, null, ['error' => $message]);
        });

        return $payout;
    }

    private function assertNoOutstandingRefundDebt(User $provider): void
    {
        $exists = Refund::query()
            ->join('pesanan', 'pesanan.id', '=', 'refund.pesanan_id')
            ->where('pesanan.penyedia_id', $provider->id)
            ->where('refund.kekurangan', '>', 0)
            ->exists();

        if ($exists) {
            throw new BusinessException(
                'Masih ada kekurangan pengembalian dana yang harus diselesaikan sebelum pencairan berikutnya.',
                'TAGIHAN_REFUND',
                422,
            );
        }
    }

    private function assertNoActiveEscrow(User $provider): void
    {
        $activeOrderStatuses = [
            'MENUNGGU_KONFIRMASI',
            'MENUNGGU_BAYAR',
            'DIPROSES',
            'DIKERJAKAN',
            'SELESAI',
            'SENGKETA',
            'DIBEKUKAN',
        ];

        $exists = Escrow::query()
            ->join('pesanan', 'pesanan.id', '=', 'escrow.pesanan_id')
            ->where('pesanan.penyedia_id', $provider->id)
            ->whereIn('escrow.status', [EscrowStatus::Ditahan->value, EscrowStatus::Dibekukan->value])
            ->whereIn('pesanan.status', $activeOrderStatuses)
            ->exists();

        if ($exists) {
            throw new BusinessException(
                'Pencairan tidak dapat diajukan selama masih ada pesanan aktif yang dananya tertahan.',
                'ACTIVE_ESCROW_EXISTS',
                422,
            );
        }
    }
}
