<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Kategori
 */
class KategoriResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'nama' => $this->nama,
            'slug' => $this->slug,
            'ikon' => $this->ikon,
            'urutan' => (int) $this->urutan,
            'aktif' => (bool) $this->aktif,
            'jumlah_jasa' => (int) ($this->resource->getAttribute('jumlah_jasa') ?? 0),
        ];
    }
}
