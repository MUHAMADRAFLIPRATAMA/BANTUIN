<?php

declare(strict_types=1);

namespace App\Services\Requests;

use App\Enums\OfferStatus;
use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessException;
use App\Models\Jasa;
use App\Models\JasaArea;
use App\Models\Kategori;
use App\Models\PermintaanFoto;
use App\Models\PermintaanJasa;
use App\Models\TitikTemu;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FileStorageService;
use App\Services\ForbiddenContentChecker;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Permintaan jasa (Modul E) dengan validasi layanan terlarang dan visibilitas
 * penyedia terverifikasi pada kategori & zona yang sama (FR-E01, E02, E09).
 */
final class ServiceRequestService
{
    public function __construct(
        private readonly ForbiddenContentChecker $forbidden,
        private readonly FileStorageService $files,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{judul: string, deskripsi: string, kategori_id: string, anggaran?: int|null, tenggat: string, titik_temu_id?: string|null, lokasi?: string|null}  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function create(User $user, array $data, array $photos = []): PermintaanJasa
    {
        $this->forbidden->assertAllowed((string) $data['judul'], (string) $data['deskripsi']);

        $kategori = Kategori::query()->where('public_id', (string) $data['kategori_id'])->where('aktif', true)->first();

        if ($kategori === null) {
            throw new BusinessException('Kategori tidak ditemukan atau tidak aktif.', 'CATEGORY_NOT_FOUND', 422);
        }

        $tenggat = CarbonImmutable::parse((string) $data['tenggat']);

        if ($tenggat->isPast()) {
            throw new BusinessException('Tenggat permintaan harus di masa depan.', 'DEADLINE_IN_PAST', 422);
        }

        $titikId = null;

        if (! empty($data['titik_temu_id'])) {
            $titik = TitikTemu::query()->where('public_id', (string) $data['titik_temu_id'])->where('aktif', true)->first();

            if ($titik === null) {
                throw new BusinessException('Titik temu tidak ditemukan atau tidak aktif.', 'MEETING_POINT_INVALID', 422);
            }

            $titikId = $titik->id;
        }

        return DB::transaction(function () use ($user, $data, $kategori, $tenggat, $titikId, $photos): PermintaanJasa {
            $permintaan = PermintaanJasa::create([
                'user_id' => $user->id,
                'kategori_id' => $kategori->id,
                'judul' => trim((string) $data['judul']),
                'deskripsi' => trim((string) $data['deskripsi']),
                'anggaran' => isset($data['anggaran']) ? (int) $data['anggaran'] : null,
                'tenggat' => $tenggat,
                'titik_temu_id' => $titikId,
                'lokasi' => $data['lokasi'] ?? null,
                'status' => RequestStatus::Terbuka,
            ]);

            foreach ($photos as $photo) {
                $path = $this->files->storeImage(
                    $photo,
                    'requests/'.$permintaan->public_id,
                    (int) config('kampusjasa.uploads.service_photo_max_kb', 5120),
                );

                PermintaanFoto::create(['permintaan_id' => $permintaan->id, 'path' => $path]);
            }

            $this->audit->log('permintaan.buat', 'permintaan_jasa', $permintaan->id, null, ['judul' => $permintaan->judul], $user);

            return $permintaan;
        });
    }

    public function close(PermintaanJasa $permintaan, User $user, ?string $reason): PermintaanJasa
    {
        if ($permintaan->user_id !== $user->id) {
            throw BusinessException::forbidden('Permintaan bukan milik Anda.');
        }

        if ($permintaan->status !== RequestStatus::Terbuka) {
            throw new BusinessException('Permintaan sudah tidak terbuka.', 'REQUEST_CLOSED', 422);
        }

        return DB::transaction(function () use ($permintaan, $user, $reason): PermintaanJasa {
            $permintaan->forceFill([
                'status' => RequestStatus::Ditutup,
                'alasan_tutup' => $reason,
            ])->save();

            $permintaan->penawaran()
                ->where('status', OfferStatus::Menunggu->value)
                ->update(['status' => OfferStatus::Gugur->value]);

            $this->audit->log('permintaan.tutup', 'permintaan_jasa', $permintaan->id, null, ['alasan' => $reason], $user);

            return $permintaan;
        });
    }

    /**
     * @param  array{kategori?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, PermintaanJasa>
     */
    public function availableForProvider(User $provider, array $filters = []): LengthAwarePaginator
    {
        $profile = $provider->penyediaProfil;

        if ($profile === null || $profile->status_verifikasi !== VerificationStatus::Terverifikasi) {
            throw new BusinessException('Hanya penyedia terverifikasi yang dapat melihat permintaan.', 'PROVIDER_NOT_VERIFIED', 403);
        }

        $kategoriIds = Jasa::query()
            ->where('penyedia_id', $provider->id)
            ->where('status', 'aktif')
            ->pluck('kategori_id')
            ->unique()
            ->all();

        $zonaIds = JasaArea::query()
            ->join('jasa', 'jasa.id', '=', 'jasa_area.jasa_id')
            ->where('jasa.penyedia_id', $provider->id)
            ->pluck('jasa_area.zona_id')
            ->unique()
            ->all();

        $query = PermintaanJasa::query()
            ->with(['kategori', 'titikTemu', 'user'])
            ->where('status', RequestStatus::Terbuka->value)
            ->where('tenggat', '>', now())
            ->whereIn('kategori_id', $kategoriIds === [] ? [-1] : $kategoriIds)
            ->where(function ($builder) use ($zonaIds): void {
                if ($zonaIds === []) {
                    $builder->whereRaw('1 = 0');

                    return;
                }

                $builder->whereHas('titikTemu', fn ($titik) => $titik->whereIn('zona_id', $zonaIds));
            })
            ->orderBy('tenggat');

        if (! empty($filters['kategori'])) {
            $query->whereHas('kategori', fn ($kategori) => $kategori->where('slug', $filters['kategori']));
        }

        $perPage = min(50, max(1, (int) ($filters['per_page'] ?? 20)));

        return $query->paginate($perPage);
    }

    /**
     * @return LengthAwarePaginator<int, PermintaanJasa>
     */
    public function mine(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return PermintaanJasa::query()
            ->with(['kategori', 'titikTemu'])
            ->withCount('penawaran')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
