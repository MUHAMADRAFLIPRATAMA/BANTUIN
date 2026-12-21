<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Jasa;
use App\Services\FileStorageService;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Jasa
 */
class JasaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $files = app(FileStorageService::class);
        $jarak = $this->resource->getAttribute('jarak_km');

        return [
            'id' => $this->public_id,
            'judul' => $this->judul,
            'deskripsi' => $this->deskripsi,
            'harga' => (int) $this->harga,
            'satuan' => $this->satuan->value,
            'satuan_label' => $this->satuan->label(),
            'durasi_menit' => (int) $this->durasi_menit,
            'harga_termasuk_biaya' => (bool) $this->harga_termasuk_biaya,
            'status' => $this->status->value,
            'dilihat' => (int) $this->dilihat,
            'jumlah_dipesan' => (int) $this->jumlah_dipesan,
            'jarak_km' => $jarak === null ? null : round((float) $jarak, 2),
            'kategori' => $this->whenLoaded('kategori', fn () => [
                'id' => $this->kategori->public_id,
                'nama' => $this->kategori->nama,
                'slug' => $this->kategori->slug,
            ]),
            'foto_urls' => $this->whenLoaded('foto', fn () => $this->foto
                ->map(fn ($foto): ?string => $files->signedUrl($foto->path))
                ->filter()
                ->values()
                ->all()),
            'foto_utama' => $this->whenLoaded('foto', fn () => $files->signedUrl($this->foto->first()?->path)),
            'fotos' => $this->whenLoaded('foto', fn () => $this->foto
                ->map(fn ($foto): array => ['url' => $files->signedUrl($foto->path)])
                ->filter(fn (array $foto): bool => $foto['url'] !== null)
                ->values()
                ->all()),
            'penyedia' => $this->whenLoaded('penyedia', fn () => $this->providerPayload()),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function providerPayload(): array
    {
        $profile = $this->penyedia->penyediaProfil;
        $files = app(FileStorageService::class);

        return [
            'id' => $this->penyedia->public_id,
            'nama' => $profile->nama_tampilan,
            'foto_url' => $files->signedUrl($profile->foto),
            'bio' => $profile->bio,
            'status_verifikasi' => $profile->status_verifikasi->value,
            'rating_rata' => $profile->rating_rata,
            'jumlah_ulasan' => $profile->jumlah_ulasan,
            'jumlah_selesai' => $profile->jumlah_selesai,
            'skor_keandalan' => $profile->skor_keandalan,
            'mode_libur' => (bool) $profile->mode_libur,
            'badge_teratas' => (float) $profile->rating_rata >= 4.5 && (int) $profile->jumlah_selesai >= 10,
        ];
    }
}
