<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ZonaLayanan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ZonaLayanan
 */
class ZonaLayananResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'nama' => $this->nama,
            'tipe' => $this->tipe,
            'pusat_lat' => (float) $this->pusat_lat,
            'pusat_lng' => (float) $this->pusat_lng,
            'radius_m' => (int) $this->radius_m,
            'aktif' => (bool) $this->aktif,
            'titik_temu' => TitikTemuResource::collection($this->whenLoaded('titikTemu')),
        ];
    }
}
