<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\RiwayatStatusAkun;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RiwayatStatusAkun
 */
class RiwayatStatusAkunResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'status_lama' => $this->status_lama,
            'status_baru' => $this->status_baru,
            'alasan' => $this->alasan,
            'sampai_pada' => Time::toApi($this->sampai_pada),
            'dibuat_pada' => Time::toApi($this->created_at),
            'admin' => $this->whenLoaded('admin', fn () => $this->admin === null ? null : [
                'id' => $this->admin->public_id,
                'nama' => $this->admin->nama,
            ]),
        ];
    }
}
