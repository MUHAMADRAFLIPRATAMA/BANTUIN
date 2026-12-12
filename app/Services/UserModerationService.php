<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserStatus;
use App\Exceptions\BusinessException;
use App\Models\RiwayatStatusAkun;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Penangguhan/pemblokiran akun dengan alasan, masa berlaku, dan riwayat
 * (FR-B06, FR-B07, FR-M07).
 */
final class UserModerationService
{
    public function __construct(
        private readonly TokenService $tokens,
        private readonly AuditLogger $audit,
    ) {}

    public function restrict(
        User $target,
        User $admin,
        UserStatus $status,
        string $reason,
        ?CarbonInterface $until = null,
    ): RiwayatStatusAkun {
        if ($status === UserStatus::Aktif) {
            throw new BusinessException('Gunakan endpoint pengaktifan kembali untuk status aktif.', 'INVALID_STATUS', 422);
        }

        if ($target->isAdmin()) {
            throw new BusinessException('Akun admin tidak dapat dibatasi melalui endpoint ini.', 'FORBIDDEN_TARGET', 403);
        }

        return DB::transaction(function () use ($target, $admin, $status, $reason, $until): RiwayatStatusAkun {
            $before = $target->status;

            $target->forceFill(['status' => $status])->save();

            $riwayat = RiwayatStatusAkun::create([
                'user_id' => $target->id,
                'status_lama' => $before->value,
                'status_baru' => $status->value,
                'alasan' => $reason,
                'admin_id' => $admin->id,
                'sampai_pada' => $until,
            ]);

            $this->tokens->revokeAllForUser($target);

            $this->audit->log(
                'akun.batasi',
                'users',
                $target->id,
                ['status' => $before->value],
                ['status' => $status->value, 'alasan' => $reason],
                $admin,
            );

            return $riwayat;
        });
    }

    public function restore(User $target, ?User $admin, string $reason): RiwayatStatusAkun
    {
        return DB::transaction(function () use ($target, $admin, $reason): RiwayatStatusAkun {
            $before = $target->status;

            $target->forceFill(['status' => UserStatus::Aktif])->save();

            $riwayat = RiwayatStatusAkun::create([
                'user_id' => $target->id,
                'status_lama' => $before->value,
                'status_baru' => UserStatus::Aktif->value,
                'alasan' => $reason,
                'admin_id' => $admin?->id,
            ]);

            $this->audit->log(
                'akun.aktifkan_kembali',
                'users',
                $target->id,
                ['status' => $before->value],
                ['status' => 'aktif', 'alasan' => $reason],
                $admin,
            );

            return $riwayat;
        });
    }
}
