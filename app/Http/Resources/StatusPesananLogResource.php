<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\StatusPesananLog;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StatusPesananLog
 */
class StatusPesananLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status_lama' => $this->status_lama,
            'status_baru' => $this->status_baru,
            'aktor_peran' => $this->aktor_peran,
            'catatan' => $this->catatan,
            'waktu' => Time::toApi($this->created_at),
        ];
    }
}
