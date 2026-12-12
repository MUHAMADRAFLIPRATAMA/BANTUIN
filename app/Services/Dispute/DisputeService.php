<?php

declare(strict_types=1);

namespace App\Services\Dispute;

use App\Enums\DisputeDecision;
use App\Enums\DisputeStatus;
use App\Enums\OrderStatus;
use App\Enums\RefundType;
use App\Enums\SanctionLevel;
use App\Exceptions\BusinessException;
use App\Models\Escrow;
use App\Models\Pesanan;
use App\Models\Sanksi;
use App\Models\Sengketa;
use App\Models\SengketaBukti;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Escrow\EscrowService;
use App\Services\FileStorageService;
use App\Services\NotificationService;
use App\Services\Orders\OrderStateMachine;
use App\Services\Payment\RefundService;
use App\Services\SanctionService;
use App\Support\Rupiah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Sengketa: batas 3x24 jam, pembekuan escrow, bukti maksimal 10 berkas,
 * keputusan admin beralasan, refund via gateway, dan sanksi bertingkat
 * (FR-J01..J09, BR-13, BR-14).
 */
final class DisputeService
{
    public function __construct(
        private readonly OrderStateMachine $state,
        private readonly EscrowService $escrow,
        private readonly RefundService $refunds,
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{alasan_kategori: string, kronologi: string}  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function submit(Pesanan $pesanan, User $user, array $data, array $files = []): Sengketa
    {
        if (! $pesanan->isParticipant($user->id)) {
            throw BusinessException::forbidden('Anda bukan peserta pesanan ini.');
        }

        if (Sengketa::query()->where('pesanan_id', $pesanan->id)->exists()) {
            throw new BusinessException('Pesanan ini sudah memiliki sengketa.', 'DISPUTE_EXISTS', 409);
        }

        $allowedStatuses = [OrderStatus::Diproses, OrderStatus::Dikerjakan, OrderStatus::Selesai, OrderStatus::Ditutup];

        if (! in_array($pesanan->status, $allowedStatuses, true)) {
            throw new BusinessException('Sengketa tidak dapat diajukan pada status pesanan ini.', 'INVALID_STATUS', 422);
        }

        $window = (int) config('kampusjasa.orders.dispute_window_hours', 72);
        $reference = $pesanan->ditutup_pada ?? $pesanan->selesai_pada;

        if ($reference !== null && $reference->copy()->addHours($window)->isPast()) {
            throw new BusinessException(
                'Batas waktu pengajuan sengketa (3x24 jam) telah lewat.',
                'DISPUTE_WINDOW_EXPIRED',
                422,
            );
        }

        if ($files !== [] && count($files) > (int) config('kampusjasa.uploads.dispute_max_files', 10)) {
            throw new BusinessException('Bukti sengketa maksimal 10 berkas.', 'EVIDENCE_LIMIT', 422);
        }

        return DB::transaction(function () use ($pesanan, $user, $data, $files): Sengketa {
            $sengketa = Sengketa::create([
                'pesanan_id' => $pesanan->id,
                'pengaju_id' => $user->id,
                'alasan_kategori' => (string) $data['alasan_kategori'],
                'kronologi' => (string) $data['kronologi'],
                'status' => DisputeStatus::Diajukan,
            ]);

            foreach ($files as $file) {
                $this->storeEvidence($sengketa, $user, $file, null);
            }

            if ($pesanan->escrow()->exists()) {
                $this->escrow->freeze($pesanan, 'Sengketa diajukan: '.$data['alasan_kategori'], $user);
            }

            $this->state->transition(
                $pesanan,
                OrderStatus::Sengketa,
                $user,
                $user->id === $pesanan->user_id ? 'user' : 'penyedia',
                'Sengketa diajukan.',
            );

            $other = $pesanan->user_id === $user->id ? $pesanan->penyedia : $pesanan->user;

            $this->notifications->notify(
                $other,
                'sengketa',
                'Sengketa Diajukan',
                'Sengketa diajukan untuk pesanan '.$pesanan->kode.'. Dana escrow dibekukan sampai keputusan admin.',
                ['pesanan_id' => $pesanan->public_id],
            );

            $this->audit->log('sengketa.ajukan', 'sengketa', $sengketa->id, null, [
                'kategori' => $data['alasan_kategori'],
            ], $user);

            return $sengketa;
        });
    }

    public function addEvidence(Sengketa $sengketa, User $user, UploadedFile $file, ?string $keterangan): SengketaBukti
    {
        if (! $sengketa->pesanan->isParticipant($user->id)) {
            throw BusinessException::forbidden('Anda bukan peserta sengketa ini.');
        }

        if (in_array($sengketa->status, [DisputeStatus::Diputuskan, DisputeStatus::Ditutup], true)) {
            throw new BusinessException('Sengketa sudah diputuskan.', 'DISPUTE_CLOSED', 422);
        }

        $max = (int) config('kampusjasa.uploads.dispute_max_files', 10);

        if ($sengketa->bukti()->count() >= $max) {
            throw new BusinessException('Bukti sengketa maksimal 10 berkas.', 'EVIDENCE_LIMIT', 422);
        }

        return $this->storeEvidence($sengketa, $user, $file, $keterangan);
    }

    public function decide(
        Sengketa $sengketa,
        User $admin,
        DisputeDecision $decision,
        ?int $nominal,
        string $note,
    ): Sengketa {
        if (in_array($sengketa->status, [DisputeStatus::Diputuskan, DisputeStatus::Ditutup], true)) {
            throw new BusinessException('Sengketa sudah diputuskan.', 'DISPUTE_CLOSED', 422);
        }

        $pesanan = $sengketa->pesanan;
        $escrow = Escrow::query()->where('pesanan_id', $pesanan->id)->first();

        if ($escrow === null) {
            throw new BusinessException('Dana escrow tidak tersedia untuk sengketa ini.', 'ESCROW_NOT_AVAILABLE', 422);
        }

        $total = $escrow->nominal_ditahan;

        $nominal = match ($decision) {
            DisputeDecision::RefundPenuh => $total,
            DisputeDecision::RefundSebagian => (int) ($nominal ?? 0),
            DisputeDecision::LanjutKerja => 0,
        };

        if ($decision === DisputeDecision::RefundSebagian && ($nominal <= 0 || $nominal >= $total)) {
            throw new BusinessException('Nominal refund sebagian harus di antara 0 dan total pesanan.', 'INVALID_REFUND_AMOUNT', 422);
        }

        return DB::transaction(function () use ($sengketa, $pesanan, $admin, $decision, $nominal, $note, $total): Sengketa {
            if ($decision === DisputeDecision::LanjutKerja) {
                $this->escrow->unfreeze($pesanan, $admin);

                $this->state->transition(
                    $pesanan,
                    OrderStatus::Diproses,
                    $admin,
                    'admin',
                    'Sengketa diputuskan: pekerjaan dilanjutkan.',
                );
            } else {
                $compensation = 0;

                if ($decision === DisputeDecision::RefundSebagian) {
                    $remaining = $total - $nominal;
                    $commission = Rupiah::percentOf($remaining, (float) $pesanan->komisi_persen);
                    $compensation = max(0, $remaining - $commission);
                }

                $this->refunds->refundOrder(
                    $pesanan,
                    $decision === DisputeDecision::RefundPenuh ? RefundType::Penuh : RefundType::Sebagian,
                    $nominal,
                    'Keputusan sengketa: '.$note,
                    $compensation,
                    $admin,
                );

                $this->state->transition(
                    $pesanan,
                    $decision === DisputeDecision::RefundPenuh ? OrderStatus::Dibatalkan : OrderStatus::Ditutup,
                    $admin,
                    'admin',
                    'Sengketa diputuskan: '.$decision->label().'.',
                );
            }

            $sengketa->forceFill([
                'status' => DisputeStatus::Diputuskan,
                'keputusan' => $decision,
                'nominal_refund' => $nominal,
                'catatan_keputusan' => $note,
                'diputus_oleh' => $admin->id,
                'diputus_pada' => now(),
            ])->save();

            foreach ([$pesanan->user, $pesanan->penyedia] as $participant) {
                $this->notifications->notify(
                    $participant,
                    'sengketa',
                    'Keputusan Sengketa',
                    'Sengketa pesanan '.$pesanan->kode.' diputuskan: '.$decision->label().'. '.$note,
                    ['pesanan_id' => $pesanan->public_id],
                );
            }

            $this->audit->log('sengketa.putus', 'sengketa', $sengketa->id, null, [
                'keputusan' => $decision->value,
                'nominal' => $nominal,
                'catatan' => $note,
            ], $admin);

            $this->checkProviderDisputeHistory($pesanan->penyedia_id, $admin);

            return $sengketa;
        });
    }

    private function checkProviderDisputeHistory(int $providerId, User $admin): void
    {
        $days = (int) config('kampusjasa.sanctions.provider_dispute_window_days', 30);
        $threshold = (int) config('kampusjasa.sanctions.provider_disputes_for_restriction', 3);

        $count = Sengketa::query()
            ->join('pesanan', 'pesanan.id', '=', 'sengketa.pesanan_id')
            ->where('pesanan.penyedia_id', $providerId)
            ->whereIn('sengketa.keputusan', [
                DisputeDecision::RefundPenuh->value,
                DisputeDecision::RefundSebagian->value,
            ])
            ->where('sengketa.diputus_pada', '>=', now()->subDays($days))
            ->count();

        if ($count < $threshold) {
            return;
        }

        $active = Sanksi::query()
            ->where('user_id', $providerId)
            ->whereIn('tingkat', ['pembatasan', 'penangguhan', 'blokir'])
            ->where(function ($query): void {
                $query->whereNull('selesai')->orWhere('selesai', '>', now());
            })
            ->exists();

        if ($active) {
            return;
        }

        app(SanctionService::class)->apply(
            User::query()->findOrFail($providerId),
            null,
            SanctionLevel::Pembatasan,
            'Tiga sengketa dimenangkan pembeli dalam 30 hari terakhir.',
            now()->addDays((int) config('kampusjasa.sanctions.provider_restriction_days', 14)),
            $admin,
        );
    }

    private function storeEvidence(Sengketa $sengketa, User $user, UploadedFile $file, ?string $keterangan): SengketaBukti
    {
        $path = $this->files->storeDocument(
            $file,
            'disputes/'.$sengketa->public_id,
            (int) config('kampusjasa.uploads.dispute_file_max_kb', 10240),
        );

        return SengketaBukti::create([
            'sengketa_id' => $sengketa->id,
            'pengunggah_id' => $user->id,
            'path' => $path,
            'keterangan' => $keterangan,
        ]);
    }
}
