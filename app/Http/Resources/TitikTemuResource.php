<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TitikTemu;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TitikTemu
 */
class TitikTemuResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'nama' => $this->nama,
            'alamat' => $this->alamat,
            'lat' => (float) $this->lat,
            'lng' => (float) $this->lng,
            'aktif' => (bool) $this->aktif,
        ];
    }
}
