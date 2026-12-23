<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ServiceStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessException;
use App\Models\JadwalJasa;
use App\Models\Jasa;
use App\Models\JasaArea;
use App\Models\JasaFoto;
use App\Models\JasaOpsi;
use App\Models\Kategori;
use App\Models\PenyediaProfil;
use App\Models\TitikTemu;
use App\Models\User;
use App\Models\ZonaLayanan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Pengelolaan jasa oleh penyedia (Modul C) termasuk validasi layanan
 * terlarang, batas foto, jadwal, area, dan publikasi.
 */
final class ServiceManagementService
{
    public function __construct(
        private readonly FileStorageService $files,
        private readonly ForbiddenContentChecker $forbidden,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function create(User $provider, array $data, array $photos = []): Jasa
    {
        $this->forbidden->assertAllowed(
            (string) $data['judul'],
            (string) $data['deskripsi'],
            ...array_map(static fn (array $opsi): string => (string) $opsi['nama'], $data['opsi'] ?? []),
        );

        return DB::transaction(function () use ($provider, $data, $photos): Jasa {
            $jasa = Jasa::create([
                'penyedia_id' => $provider->id,
                'kategori_id' => $this->resolveKategori((string) $data['kategori_id'])->id,
                'judul' => trim((string) $data['judul']),
                'deskripsi' => trim((string) $data['deskripsi']),
                'harga' => (int) $data['harga'],
                'satuan' => $data['satuan'],
                'durasi_menit' => (int) $data['durasi_menit'],
                'status' => ServiceStatus::Draf,
                'harga_termasuk_biaya' => (bool) ($data['harga_termasuk_biaya'] ?? false),
            ]);

            $this->syncOptions($jasa, $data['opsi'] ?? []);
            $this->syncSchedule($jasa, $data['jadwal'] ?? []);
            $this->syncArea($jasa, $data['zona_ids'] ?? [], $data['titik_temu_ids'] ?? []);
            $this->addPhotos($jasa, $photos);

            $this->audit->log('jasa.buat', 'jasa', $jasa->id, null, ['judul' => $jasa->judul], $provider);

            return $jasa;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $photos
     */
    public function update(Jasa $jasa, array $data, array $photos = []): Jasa
    {
        $this->forbidden->assertAllowed(
            (string) ($data['judul'] ?? $jasa->judul),
            (string) ($data['deskripsi'] ?? $jasa->deskripsi),
            ...array_map(static fn (array $opsi): string => (string) $opsi['nama'], $data['opsi'] ?? []),
        );

        return DB::transaction(function () use ($jasa, $data, $photos): Jasa {
            $before = $jasa->only(['judul', 'harga', 'status']);

            if (isset($data['kategori_id'])) {
                $data['kategori_id'] = $this->resolveKategori((string) $data['kategori_id'])->id;
            }

            $jasa->fill(array_intersect_key($data, array_flip([
                'kategori_id',
                'judul',
                'deskripsi',
                'harga',
                'satuan',
                'durasi_menit',
                'harga_termasuk_biaya',
            ])))->save();

            if (array_key_exists('opsi', $data)) {
                $this->syncOptions($jasa, $data['opsi'] ?? []);
            }

            if (array_key_exists('jadwal', $data)) {
                $this->syncSchedule($jasa, $data['jadwal'] ?? []);
            }

            if (array_key_exists('zona_ids', $data) || array_key_exists('titik_temu_ids', $data)) {
                $currentArea = $jasa->area()->with(['zona', 'titikTemu'])->get();
                $zonaIds = array_key_exists('zona_ids', $data)
                    ? ($data['zona_ids'] ?? [])
                    : $currentArea->map(fn ($area): ?string => $area->zona?->public_id)->filter()->values()->all();
                $titikIds = array_key_exists('titik_temu_ids', $data)
                    ? ($data['titik_temu_ids'] ?? [])
                    : $currentArea->map(fn ($area): ?string => $area->titikTemu?->public_id)->filter()->values()->all();

                $this->syncArea($jasa, $zonaIds, $titikIds);
            }

            $this->addPhotos($jasa, $photos);

            $this->audit->log(
                'jasa.ubah',
                'jasa',
                $jasa->id,
                $before,
                $jasa->fresh()->only(['judul', 'harga', 'status']),
                $jasa->penyedia,
            );

            return $jasa->fresh();
        });
    }

    public function publish(Jasa $jasa): Jasa
    {
        $provider = $jasa->penyedia;
        $profile = $provider->penyediaProfil;

        if ($profile === null || $profile->status_verifikasi !== VerificationStatus::Terverifikasi) {
            throw new BusinessException(
                'Jasa hanya dapat ditayangkan setelah akun penyedia terverifikasi.',
                'PROVIDER_NOT_VERIFIED',
                403,
            );
        }

        if ($jasa->harga <= 0) {
            throw new BusinessException('Harga jasa harus lebih dari nol.', 'INVALID_PRICE', 422);
        }

        if ($jasa->foto()->count() < 1) {
            throw new BusinessException('Jasa harus memiliki minimal satu foto.', 'PHOTO_REQUIRED', 422);
        }

        if ($jasa->jadwal()->count() < 1) {
            throw new BusinessException('Jasa harus memiliki jadwal ketersediaan.', 'SCHEDULE_REQUIRED', 422);
        }

        $this->forbidden->assertAllowed(
            $jasa->judul,
            $jasa->deskripsi,
            ...$jasa->opsi()->pluck('nama')->map(fn ($nama): string => (string) $nama)->all(),
        );

        $jasa->forceFill(['status' => ServiceStatus::Aktif, 'alasan_moderasi' => null])->save();

        $this->audit->log('jasa.publikasi', 'jasa', $jasa->id, ['status' => 'draf'], ['status' => 'aktif'], $provider);

        return $jasa;
    }

    public function archive(Jasa $jasa): Jasa
    {
        $jasa->forceFill(['status' => ServiceStatus::Diarsipkan])->save();

        $this->audit->log('jasa.arsipkan', 'jasa', $jasa->id, null, ['status' => 'diarsipkan'], $jasa->penyedia);

        return $jasa;
    }

    public function hide(Jasa $jasa, User $admin, string $reason): Jasa
    {
        $before = $jasa->status->value;

        $jasa->forceFill([
            'status' => ServiceStatus::Disembunyikan,
            'alasan_moderasi' => $reason,
        ])->save();

        $this->audit->log('jasa.sembunyikan', 'jasa', $jasa->id, ['status' => $before], ['status' => 'disembunyikan', 'alasan' => $reason], $admin);

        return $jasa;
    }

    public function setLibur(User $provider, bool $libur): PenyediaProfil
    {
        $profile = PenyediaProfil::query()->firstOrCreate(
            ['user_id' => $provider->id],
            ['nama_tampilan' => $provider->nama],
        );

        $profile->forceFill(['mode_libur' => $libur])->save();

        $this->audit->log('penyedia.mode_libur', 'penyedia_profil', $profile->id, ['mode_libur' => ! $libur], ['mode_libur' => $libur], $provider);

        return $profile;
    }

    /**
     * @param  array<int, UploadedFile>  $photos
     */
    public function addPhotos(Jasa $jasa, array $photos): void
    {
        $max = (int) config('kampusjasa.uploads.service_photos_max', 5);
        $existing = $jasa->foto()->count();

        if ($photos === []) {
            return;
        }

        if ($existing + count($photos) > $max) {
            throw new BusinessException(
                sprintf('Jasa maksimal memiliki %d foto.', $max),
                'PHOTO_LIMIT_EXCEEDED',
                422,
            );
        }

        $urutan = $existing;

        foreach ($photos as $photo) {
            $path = $this->files->storeImage(
                $photo,
                'services/'.$jasa->public_id,
                (int) config('kampusjasa.uploads.service_photo_max_kb', 5120),
            );

            JasaFoto::create([
                'jasa_id' => $jasa->id,
                'path' => $path,
                'urutan' => $urutan++,
            ]);
        }
    }

    public function deletePhoto(Jasa $jasa, JasaFoto $foto): void
    {
        if ($foto->jasa_id !== $jasa->id) {
            throw BusinessException::notFound('Foto tidak ditemukan pada jasa ini.');
        }

        $this->files->delete($foto->path);
        $foto->delete();
    }

    /**
     * @return array<string, mixed>
     */
    public function stats(Jasa $jasa): array
    {
        $profile = $jasa->penyedia->penyediaProfil;

        return [
            'dilihat' => (int) $jasa->dilihat,
            'jumlah_dipesan' => (int) $jasa->jumlah_dipesan,
            'rating_rata' => $profile->rating_rata,
            'jumlah_ulasan' => $profile->jumlah_ulasan,
            'jumlah_selesai' => $profile->jumlah_selesai,
        ];
    }

    /**
     * @param  array<int, array{nama: string, harga_tambahan: int}>  $options
     */
    private function syncOptions(Jasa $jasa, array $options): void
    {
        JasaOpsi::query()->where('jasa_id', $jasa->id)->delete();

        foreach ($options as $option) {
            JasaOpsi::create([
                'jasa_id' => $jasa->id,
                'nama' => trim((string) $option['nama']),
                'harga_tambahan' => (int) $option['harga_tambahan'],
            ]);
        }
    }

    /**
     * @param  array<int, array{hari: int, jam_mulai: string, jam_selesai: string, kuota: int}>  $schedules
     */
    private function syncSchedule(Jasa $jasa, array $schedules): void
    {
        JadwalJasa::query()->where('jasa_id', $jasa->id)->delete();

        foreach ($schedules as $schedule) {
            JadwalJasa::create([
                'jasa_id' => $jasa->id,
                'hari' => (int) $schedule['hari'],
                'jam_mulai' => $schedule['jam_mulai'],
                'jam_selesai' => $schedule['jam_selesai'],
                'kuota' => (int) $schedule['kuota'],
            ]);
        }
    }

    /**
     * @param  array<int, string>  $zonaIds
     * @param  array<int, string>  $titikIds
     */
    private function syncArea(Jasa $jasa, array $zonaIds, array $titikIds): void
    {
        JasaArea::query()->where('jasa_id', $jasa->id)->delete();

        $points = TitikTemu::query()->whereIn('public_id', $titikIds)->get();
        $zones = ZonaLayanan::query()->whereIn('public_id', $zonaIds)->get();
        $coveredZones = [];

        foreach ($points as $point) {
            JasaArea::create([
                'jasa_id' => $jasa->id,
                'zona_id' => $point->zona_id,
                'titik_temu_id' => $point->id,
            ]);
            $coveredZones[$point->zona_id] = true;
        }

        foreach ($zones as $zone) {
            if (! isset($coveredZones[$zone->id])) {
                JasaArea::create([
                    'jasa_id' => $jasa->id,
                    'zona_id' => $zone->id,
                    'titik_temu_id' => null,
                ]);
            }
        }
    }

    private function resolveKategori(string $publicId): Kategori
    {
        $kategori = Kategori::query()->where('public_id', $publicId)->where('aktif', true)->first();

        if ($kategori === null) {
            throw new BusinessException('Kategori tidak ditemukan atau tidak aktif.', 'CATEGORY_NOT_FOUND', 422);
        }

        return $kategori;
    }
}
