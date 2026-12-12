<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Pengumuman;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pengumuman
 */
class PengumumanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'judul' => $this->judul,
            'isi' => $this->isi,
            'segmen' => $this->segmen,
            'aktif' => (bool) $this->aktif,
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
