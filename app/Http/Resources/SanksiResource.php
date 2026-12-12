<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Sanksi;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Sanksi
 */
class SanksiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'tingkat' => $this->tingkat->value,
            'tingkat_label' => $this->tingkat->label(),
            'alasan' => $this->alasan,
            'mulai' => Time::toApi($this->mulai),
            'selesai' => Time::toApi($this->selesai),
            'banding_status' => $this->banding_status->value,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->public_id,
                'nama' => $this->user->nama,
            ]),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
