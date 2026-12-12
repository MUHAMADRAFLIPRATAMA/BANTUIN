<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AiEscalation;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiEscalation
 */
class AiEscalationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'kategori_masalah' => $this->kategori_masalah,
            'ringkasan' => $this->ringkasan,
            'urgensi' => $this->urgensi->value,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'conversation_id' => $this->whenLoaded('conversation', fn () => $this->conversation?->public_id),
            'ditutup_pada' => Time::toApi($this->ditutup_pada),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
