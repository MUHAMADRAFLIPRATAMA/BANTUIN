<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\PerubahanJadwal;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PerubahanJadwal
 */
class PerubahanJadwalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'jadwal_lama' => Time::toApi($this->jadwal_lama),
            'jadwal_baru' => Time::toApi($this->jadwal_baru),
            'alasan' => $this->alasan,
            'status' => $this->status,
            'pengaju_id' => $this->whenLoaded('pengaju', fn () => $this->pengaju->public_id),
            'disetujui_pembeli_pada' => Time::toApi($this->disetujui_pembeli_pada),
            'disetujui_penyedia_pada' => Time::toApi($this->disetujui_penyedia_pada),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
