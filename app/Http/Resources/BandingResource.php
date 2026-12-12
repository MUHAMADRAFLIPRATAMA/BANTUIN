<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Banding;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Banding
 */
class BandingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'alasan' => $this->alasan,
            'status' => $this->status,
            'keputusan' => $this->keputusan,
            'catatan' => $this->catatan,
            'sanksi' => $this->whenLoaded('sanksi', fn () => [
                'id' => $this->sanksi->public_id,
                'tingkat' => $this->sanksi->tingkat->value,
                'alasan' => $this->sanksi->alasan,
            ]),
            'diajukan_pada' => Time::toApi($this->diajukan_pada),
            'diputus_pada' => Time::toApi($this->diputus_pada),
        ];
    }
}
