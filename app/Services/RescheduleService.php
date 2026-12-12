<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use App\Models\PerubahanJadwal;
use App\Models\Pesanan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Perubahan jadwal yang harus disetujui kedua pihak sebelum berlaku (FR-F05).
 */
final class RescheduleService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function propose(Pesanan $pesanan, User $user, string $jadwalBaru, string $alasan): PerubahanJadwal
    {
        if (! $pesanan->isParticipant($user->id)) {
            throw BusinessException::forbidden('Anda bukan peserta pesanan ini.');
        }

        if (! in_array($pesanan->status, [OrderStatus::MenungguBayar, OrderStatus::Diproses, OrderStatus::Dikerjakan], true)) {
            throw new BusinessException('Perubahan jadwal tidak dapat diajukan pada status ini.', 'INVALID_STATUS', 422);
        }

        $pending = PerubahanJadwal::query()
            ->where('pesanan_id', $pesanan->id)
            ->where('status', 'menunggu')
            ->exists();

        if ($pending) {
            throw new BusinessException('Sudah ada pengajuan perubahan jadwal yang menunggu.', 'RESCHEDULE_PENDING', 409);
        }

        $baru = CarbonImmutable::parse($jadwalBaru)->setTimezone('UTC');

        if ($baru->isPast()) {
            throw new BusinessException('Jadwal baru harus di masa depan.', 'INVALID_SCHEDULE', 422);
        }

        return DB::transaction(function () use ($pesanan, $user, $baru, $alasan): PerubahanJadwal {
            $perubahan = PerubahanJadwal::create([
                'pesanan_id' => $pesanan->id,
                'pengaju_id' => $user->id,
                'jadwal_lama' => $pesanan->jadwal_mulai,
                'jadwal_baru' => $baru,
                'alasan' => $alasan,
                'status' => 'menunggu',
                'disetujui_pembeli_pada' => $user->id === $pesanan->user_id ? now() : null,
                'disetujui_penyedia_pada' => $user->id === $pesanan->penyedia_id ? now() : null,
            ]);

            $this->audit->log('pesanan.ajukan_perubahan_jadwal', 'perubahan_jadwal', $perubahan->id, null, [
                'jadwal_baru' => $baru->toIso8601String(),
            ], $user);

            return $perubahan;
        });
    }

    public function approve(Pesanan $pesanan, PerubahanJadwal $perubahan, User $user): PerubahanJadwal
    {
        if (! $pesanan->isParticipant($user->id)) {
            throw BusinessException::forbidden('Anda bukan peserta pesanan ini.');
        }

        if ($perubahan->pesanan_id !== $pesanan->id || $perubahan->status !== 'menunggu') {
            throw new BusinessException('Pengajuan perubahan jadwal tidak ditemukan atau sudah diputuskan.', 'RESCHEDULE_INVALID', 422);
        }

        return DB::transaction(function () use ($pesanan, $perubahan, $user): PerubahanJadwal {
            if ($user->id === $pesanan->user_id) {
                $perubahan->forceFill(['disetujui_pembeli_pada' => now()])->save();
            } elseif ($user->id === $pesanan->penyedia_id) {
                $perubahan->forceFill(['disetujui_penyedia_pada' => now()])->save();
            } else {
                throw BusinessException::forbidden('Anda bukan peserta pesanan ini.');
            }

            if ($perubahan->disetujui_pembeli_pada !== null && $perubahan->disetujui_penyedia_pada !== null) {
                $pesanan->forceFill(['jadwal_mulai' => $perubahan->jadwal_baru])->save();
                $perubahan->forceFill(['status' => 'disetujui'])->save();

                $this->audit->log('pesanan.perubahan_jadwal_disetujui', 'pesanan', $pesanan->id, null, [
                    'jadwal_baru' => $perubahan->jadwal_baru->toIso8601String(),
                ], $user);
            }

            return $perubahan;
        });
    }

    public function reject(Pesanan $pesanan, PerubahanJadwal $perubahan, User $user): PerubahanJadwal
    {
        if (! $pesanan->isParticipant($user->id) || $perubahan->pesanan_id !== $pesanan->id) {
            throw BusinessException::forbidden('Anda bukan peserta pesanan ini.');
        }

        if ($perubahan->status !== 'menunggu') {
            throw new BusinessException('Pengajuan perubahan jadwal sudah diputuskan.', 'RESCHEDULE_INVALID', 422);
        }

        $perubahan->forceFill(['status' => 'ditolak'])->save();

        $this->audit->log('pesanan.perubahan_jadwal_ditolak', 'perubahan_jadwal', $perubahan->id, null, null, $user);

        return $perubahan;
    }
}
