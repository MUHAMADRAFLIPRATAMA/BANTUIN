<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\PreferensiNotifikasi;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PreferensiNotifikasi
 */
class PreferensiNotifikasiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'kanal' => $this->kanal,
            'tipe' => $this->tipe,
            'aktif' => (bool) $this->aktif,
        ];
    }
}
