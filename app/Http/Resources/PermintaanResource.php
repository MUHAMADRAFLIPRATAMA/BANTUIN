<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\PermintaanJasa;
use App\Services\FileStorageService;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PermintaanJasa
 */
class PermintaanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $files = app(FileStorageService::class);

        return [
            'id' => $this->public_id,
            'judul' => $this->judul,
            'deskripsi' => $this->deskripsi,
            'anggaran' => $this->anggaran,
            'tenggat' => Time::toApi($this->tenggat),
            'lokasi' => $this->lokasi,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'kategori' => $this->whenLoaded('kategori', fn () => [
                'id' => $this->kategori->public_id,
                'nama' => $this->kategori->nama,
                'slug' => $this->kategori->slug,
            ]),
            'titik_temu' => $this->whenLoaded('titikTemu', fn () => $this->titikTemu === null ? null : [
                'id' => $this->titikTemu->public_id,
                'nama' => $this->titikTemu->nama,
            ]),
            'foto_urls' => $this->whenLoaded('foto', fn () => $this->foto
                ->map(fn ($foto): ?string => $files->signedUrl($foto->path))
                ->filter()
                ->values()
                ->all()),
            'jumlah_penawaran' => (int) ($this->resource->getAttribute('penawaran_count') ?? 0),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
