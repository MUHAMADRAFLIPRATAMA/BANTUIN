<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\LayananTerlarang;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LayananTerlarang
 */
class LayananTerlarangResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'kategori' => $this->kategori,
            'kata_kunci' => $this->kata_kunci,
            'aktif' => (bool) $this->aktif,
        ];
    }
}
