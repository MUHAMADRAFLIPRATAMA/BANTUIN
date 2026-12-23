<?php

declare(strict_types=1);

namespace App\Services\Requests;

use App\Enums\OfferStatus;
use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessException;
use App\Models\Penawaran;
use App\Models\PermintaanJasa;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ForbiddenContentChecker;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Penawaran penyedia atas permintaan jasa (FR-E03, FR-E08).
 */
final class OfferService
{
    public function __construct(
        private readonly ForbiddenContentChecker $forbidden,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{harga: int, durasi_menit: int, catatan?: string|null}  $data
     */
    public function submit(PermintaanJasa $permintaan, User $provider, array $data): Penawaran
    {
        $profile = $provider->penyediaProfil;

        if ($profile === null || $profile->status_verifikasi !== VerificationStatus::Terverifikasi) {
            throw new BusinessException('Hanya penyedia terverifikasi yang dapat mengirim penawaran.', 'PROVIDER_NOT_VERIFIED', 403);
        }

        if ($permintaan->user_id === $provider->id) {
            throw new BusinessException('Anda tidak dapat menawar permintaan sendiri.', 'SELF_OFFER_FORBIDDEN', 403);
        }

        if ($permintaan->status !== RequestStatus::Terbuka || $permintaan->tenggat->isPast()) {
            throw new BusinessException('Permintaan sudah ditutup atau kedaluwarsa.', 'REQUEST_CLOSED', 422);
        }

        $this->forbidden->assertAllowed((string) ($data['catatan'] ?? ''));

        $exists = Penawaran::query()
            ->where('permintaan_id', $permintaan->id)
            ->where('penyedia_id', $provider->id)
            ->exists();

        if ($exists) {
            throw new BusinessException('Anda sudah mengirim penawaran untuk permintaan ini.', 'OFFER_ALREADY_SUBMITTED', 409);
        }

        $max = (int) config('kampusjasa.requests.max_offers', 10);

        $count = Penawaran::query()->where('permintaan_id', $permintaan->id)->count();

        if ($count >= $max) {
            throw new BusinessException('Jumlah penawaran untuk permintaan ini sudah mencapai batas.', 'OFFER_LIMIT_REACHED', 422);
        }

        return DB::transaction(function () use ($permintaan, $provider, $data): Penawaran {
            $penawaran = Penawaran::create([
                'permintaan_id' => $permintaan->id,
                'penyedia_id' => $provider->id,
                'harga' => (int) $data['harga'],
                'durasi_menit' => (int) $data['durasi_menit'],
                'catatan' => $data['catatan'] ?? null,
                'status' => OfferStatus::Menunggu,
            ]);

            $this->audit->log('penawaran.kirim', 'penawaran', $penawaran->id, null, ['harga' => $penawaran->harga], $provider);

            return $penawaran;
        });
    }

    /**
     * @return LengthAwarePaginator<int, Penawaran>
     */
    public function forRequest(PermintaanJasa $permintaan, User $user, int $perPage = 20): LengthAwarePaginator
    {
        if ($permintaan->user_id !== $user->id && ! $user->isAdmin()) {
            throw BusinessException::forbidden('Anda tidak berhak melihat penawaran permintaan ini.');
        }

        return Penawaran::query()
            ->with('penyedia.penyediaProfil')
            ->where('permintaan_id', $permintaan->id)
            ->orderByDesc('harga')
            ->paginate($perPage);
    }

    /**
     * @return LengthAwarePaginator<int, Penawaran>
     */
    public function mine(User $provider, int $perPage = 20): LengthAwarePaginator
    {
        return Penawaran::query()
            ->with(['permintaan.kategori', 'permintaan.titikTemu'])
            ->where('penyedia_id', $provider->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
