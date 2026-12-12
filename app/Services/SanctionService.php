<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AppealStatus;
use App\Enums\SanctionLevel;
use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\Banding;
use App\Models\Pelanggaran;
use App\Models\Sanksi;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Tangga sanksi bertingkat, eskalasi tiga pelanggaran ringan, dan banding
 * oleh admin berbeda (FR-M07, FR-M08, FR-K16, BR-20).
 */
final class SanctionService
{
    public function __construct(
        private readonly UserModerationService $moderation,
        private readonly NotificationService $notifications,
        private readonly AuditLogger $audit,
    ) {}

    public function apply(
        User $target,
        ?Pelanggaran $violation,
        SanctionLevel $level,
        string $reason,
        ?CarbonInterface $until = null,
        ?User $admin = null,
    ): Sanksi {
        if ($level === SanctionLevel::Peringatan && $violation !== null) {
            $level = $this->escalateIfNeeded($target, $violation, $level);
        }

        $end = $this->endDate($level, $until);

        $sanksi = Sanksi::create([
            'user_id' => $target->id,
            'pelanggaran_id' => $violation?->id,
            'tingkat' => $level,
            'mulai' => now(),
            'selesai' => $end,
            'alasan' => $reason,
            'dijatuhkan_oleh' => $admin?->id,
            'banding_status' => AppealStatus::TidakAda,
        ]);

        if ($level === SanctionLevel::Penangguhan) {
            $this->moderation->restrict($target, $admin ?? $target, UserStatus::Ditangguhkan, $reason, $end);
        } elseif ($level === SanctionLevel::Blokir) {
            $this->moderation->restrict($target, $admin ?? $target, UserStatus::Diblokir, $reason, null);
        }

        $this->notifications->notify(
            $target,
            'sanksi',
            'Sanksi Dijatuhkan',
            'Akun Anda dikenai sanksi '.$level->label().'. Alasan: '.$reason,
            ['sanksi_id' => $sanksi->public_id],
        );

        $this->audit->log('sanksi.jatuhkan', 'sanksi', $sanksi->id, null, [
            'tingkat' => $level->value,
            'alasan' => $reason,
        ], $admin);

        return $sanksi;
    }

    public function activeRestriction(User $user): ?Sanksi
    {
        return Sanksi::query()
            ->where('user_id', $user->id)
            ->whereIn('tingkat', [
                SanctionLevel::Pembatasan->value,
                SanctionLevel::Penangguhan->value,
                SanctionLevel::Blokir->value,
            ])
            ->where(function ($query): void {
                $query->whereNull('selesai')->orWhere('selesai', '>', now());
            })
            ->orderByDesc('id')
            ->first();
    }

    public function appeal(Sanksi $sanksi, User $user, string $alasan): Banding
    {
        if ($sanksi->user_id !== $user->id) {
            throw BusinessException::forbidden('Sanksi bukan milik Anda.');
        }

        if (! $sanksi->isActive()) {
            throw new BusinessException('Sanksi sudah berakhir.', 'SANCTION_ENDED', 422);
        }

        $window = $sanksi->tingkat === SanctionLevel::Blokir
            ? (int) config('kampusjasa.sanctions.permanent_ban_appeal_window_days', 14)
            : (int) config('kampusjasa.sanctions.appeal_window_days', 7);

        if ($sanksi->mulai->copy()->addDays($window)->isPast()) {
            throw new BusinessException('Batas waktu banding telah lewat.', 'APPEAL_WINDOW_EXPIRED', 422);
        }

        $pending = Banding::query()
            ->where('sanksi_id', $sanksi->id)
            ->where('status', 'diajukan')
            ->exists();

        if ($pending) {
            throw new BusinessException('Banding untuk sanksi ini sedang diperiksa.', 'APPEAL_PENDING', 409);
        }

        $banding = Banding::create([
            'sanksi_id' => $sanksi->id,
            'user_id' => $user->id,
            'alasan' => $alasan,
            'status' => 'diajukan',
            'diajukan_pada' => now(),
        ]);

        $sanksi->forceFill(['banding_status' => AppealStatus::Diajukan])->save();

        $this->audit->log('banding.ajukan', 'banding', $banding->id, null, null, $user);

        return $banding;
    }

    public function decideAppeal(Banding $banding, User $admin, bool $accepted, string $catatan): Banding
    {
        $sanksi = $banding->sanksi;

        if ($sanksi->dijatuhkan_oleh !== null && $sanksi->dijatuhkan_oleh === $admin->id) {
            throw new BusinessException(
                'Banding harus diperiksa admin yang berbeda dari penjatuh sanksi.',
                'APPEAL_DIFFERENT_ADMIN_REQUIRED',
                403,
            );
        }

        if ($banding->status !== 'diajukan') {
            throw new BusinessException('Banding sudah diputuskan.', 'APPEAL_DECIDED', 422);
        }

        return DB::transaction(function () use ($banding, $sanksi, $admin, $accepted, $catatan): Banding {
            $banding->forceFill([
                'status' => 'diputus',
                'diputus_oleh' => $admin->id,
                'keputusan' => $accepted ? 'diterima' : 'ditolak',
                'catatan' => $catatan,
                'diputus_pada' => now(),
            ])->save();

            $sanksi->forceFill([
                'banding_status' => $accepted ? AppealStatus::Diterima : AppealStatus::Ditolak,
            ])->save();

            if ($accepted) {
                $sanksi->forceFill(['selesai' => now()])->save();

                if (in_array($sanksi->tingkat, [SanctionLevel::Penangguhan, SanctionLevel::Blokir], true)) {
                    $this->moderation->restore($sanksi->user, $admin, 'Banding diterima: '.$catatan);
                }
            }

            $this->notifications->notify(
                $banding->pemohon,
                'banding',
                'Keputusan Banding',
                'Banding Anda '.($accepted ? 'diterima' : 'ditolak').'. '.$catatan,
                ['sanksi_id' => $sanksi->public_id],
            );

            $this->audit->log('banding.putus', 'banding', $banding->id, null, [
                'keputusan' => $accepted ? 'diterima' : 'ditolak',
                'catatan' => $catatan,
            ], $admin);

            return $banding;
        });
    }

    public function expireEndedSanctions(): int
    {
        $expired = Sanksi::query()
            ->whereNotNull('selesai')
            ->where('selesai', '<=', now())
            ->whereIn('tingkat', [SanctionLevel::Penangguhan->value, SanctionLevel::Blokir->value])
            ->get();

        $restored = 0;

        foreach ($expired as $sanksi) {
            $user = $sanksi->user;

            if ($user === null || $user->status === UserStatus::Aktif) {
                continue;
            }

            $otherActive = Sanksi::query()
                ->where('user_id', $user->id)
                ->whereKeyNot($sanksi->id)
                ->whereIn('tingkat', [SanctionLevel::Penangguhan->value, SanctionLevel::Blokir->value])
                ->where(function ($query): void {
                    $query->whereNull('selesai')->orWhere('selesai', '>', now());
                })
                ->exists();

            if ($otherActive) {
                continue;
            }

            $this->moderation->restore($user, null, 'Masa sanksi berakhir otomatis.');
            $restored++;
        }

        return $restored;
    }

    private function escalateIfNeeded(User $target, Pelanggaran $violation, SanctionLevel $current): SanctionLevel
    {
        if ($violation->tingkat->value !== 'ringan') {
            return $current;
        }

        $windowDays = (int) config('kampusjasa.sanctions.minor_violation_window_days', 90);
        $threshold = (int) config('kampusjasa.sanctions.minor_violations_for_medium', 3);

        $count = Pelanggaran::query()
            ->where('user_id', $target->id)
            ->where('tingkat', 'ringan')
            ->where('created_at', '>=', now()->subDays($windowDays))
            ->count();

        return $count >= $threshold ? SanctionLevel::Pembatasan : $current;
    }

    private function endDate(SanctionLevel $level, ?CarbonInterface $until): ?CarbonInterface
    {
        return match ($level) {
            SanctionLevel::Peringatan => $until ?? now()->addDays((int) config('kampusjasa.sanctions.warning_days', 30)),
            SanctionLevel::Pembatasan => $until ?? now()->addDays((int) config('kampusjasa.sanctions.restriction_days', 14)),
            SanctionLevel::Penangguhan => $until ?? now()->addDays((int) config('kampusjasa.sanctions.suspension_days_min', 30)),
            SanctionLevel::Blokir => null,
        };
    }
}
