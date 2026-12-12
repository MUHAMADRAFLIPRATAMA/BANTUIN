<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Exceptions\BusinessException;
use App\Models\PenyediaProfil;
use App\Models\User;
use App\Models\Verifikasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Alur verifikasi penyedia: unggah KTM + selfie, antrean admin, keputusan
 * beralasan, badge, dan pembaruan status profil (FR-B01..B05).
 */
final class VerificationService
{
    public function __construct(
        private readonly FileStorageService $files,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function submit(User $user, UploadedFile $ktm, UploadedFile $selfie): Verifikasi
    {
        if (! $user->punya_peran_penyedia) {
            throw new BusinessException(
                'Aktifkan peran penyedia terlebih dahulu sebelum mengajukan verifikasi.',
                'PROVIDER_ROLE_REQUIRED',
                403,
            );
        }

        $pending = Verifikasi::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [VerificationStatus::Menunggu, VerificationStatus::Terverifikasi])
            ->exists();

        if ($pending) {
            throw new BusinessException(
                'Anda sudah memiliki pengajuan verifikasi yang sedang diproses atau sudah terverifikasi.',
                'VERIFICATION_ALREADY_EXISTS',
                409,
            );
        }

        $maxKb = (int) config('kampusjasa.uploads.ktm_max_kb', 5120);

        $ktmPath = $this->files->storeImage($ktm, 'ktm/'.$user->public_id, $maxKb, 2000);
        $selfiePath = $this->files->storeImage($selfie, 'selfie/'.$user->public_id, $maxKb, 1200);

        return DB::transaction(function () use ($user, $ktmPath, $selfiePath): Verifikasi {
            $verifikasi = Verifikasi::create([
                'user_id' => $user->id,
                'foto_ktm' => $ktmPath,
                'foto_selfie' => $selfiePath,
                'status' => VerificationStatus::Menunggu,
            ]);

            $profil = PenyediaProfil::query()->firstOrCreate(
                ['user_id' => $user->id],
                ['nama_tampilan' => $user->nama],
            );

            $profil->forceFill(['status_verifikasi' => VerificationStatus::Menunggu])->save();

            $this->audit->log('verifikasi.ajukan', 'verifikasi', $verifikasi->id, null, ['status' => 'menunggu'], $user);

            return $verifikasi;
        });
    }

    public function approve(Verifikasi $verifikasi, User $admin): Verifikasi
    {
        if ($verifikasi->status === VerificationStatus::Terverifikasi) {
            return $verifikasi;
        }

        if ($verifikasi->status === VerificationStatus::Ditolak) {
            throw new BusinessException(
                'Pengajuan yang sudah ditolak tidak dapat disetujui; penyedia harus mengajukan ulang.',
                'VERIFICATION_REJECTED',
                422,
            );
        }

        return DB::transaction(function () use ($verifikasi, $admin): Verifikasi {
            $before = $verifikasi->status->value;

            $verifikasi->forceFill([
                'status' => VerificationStatus::Terverifikasi,
                'catatan_admin' => null,
                'diperiksa_oleh' => $admin->id,
                'diperiksa_pada' => now(),
            ])->save();

            $profil = PenyediaProfil::query()->firstOrCreate(
                ['user_id' => $verifikasi->user_id],
                ['nama_tampilan' => $verifikasi->user->nama],
            );

            $profil->forceFill([
                'status_verifikasi' => VerificationStatus::Terverifikasi,
                'nama_tampilan' => $profil->nama_tampilan ?: $verifikasi->user->nama,
            ])->save();

            $this->audit->log(
                'verifikasi.setujui',
                'verifikasi',
                $verifikasi->id,
                ['status' => $before],
                ['status' => 'terverifikasi'],
                $admin,
            );

            $this->notifications->notify(
                $verifikasi->user,
                'verifikasi',
                'Verifikasi Disetujui',
                'Akun penyedia Anda telah terverifikasi. Jasa Anda dapat ditayangkan.',
            );

            return $verifikasi;
        });
    }

    public function reject(Verifikasi $verifikasi, User $admin, string $reason): Verifikasi
    {
        if ($verifikasi->status !== VerificationStatus::Menunggu) {
            throw new BusinessException(
                'Hanya pengajuan berstatus menunggu yang dapat ditolak.',
                'VERIFICATION_NOT_PENDING',
                422,
            );
        }

        return DB::transaction(function () use ($verifikasi, $admin, $reason): Verifikasi {
            $verifikasi->forceFill([
                'status' => VerificationStatus::Ditolak,
                'catatan_admin' => $reason,
                'diperiksa_oleh' => $admin->id,
                'diperiksa_pada' => now(),
            ])->save();

            PenyediaProfil::query()
                ->where('user_id', $verifikasi->user_id)
                ->update(['status_verifikasi' => VerificationStatus::Ditolak->value]);

            $this->audit->log(
                'verifikasi.tolak',
                'verifikasi',
                $verifikasi->id,
                ['status' => 'menunggu'],
                ['status' => 'ditolak', 'alasan' => $reason],
                $admin,
            );

            $this->notifications->notify(
                $verifikasi->user,
                'verifikasi',
                'Verifikasi Ditolak',
                'Pengajuan verifikasi Anda ditolak. Alasan: '.$reason,
            );

            return $verifikasi;
        });
    }

    /**
     * @param  array<int, string>  $publicIds
     */
    public function bulkApprove(array $publicIds, User $admin): int
    {
        $items = Verifikasi::query()
            ->whereIn('public_id', $publicIds)
            ->where('status', VerificationStatus::Menunggu->value)
            ->get();

        $approved = 0;

        foreach ($items as $item) {
            $this->approve($item, $admin);
            $approved++;
        }

        return $approved;
    }
}
