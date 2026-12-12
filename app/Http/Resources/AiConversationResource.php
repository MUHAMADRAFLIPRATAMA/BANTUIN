<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AiConversation;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiConversation
 */
class AiConversationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'kanal' => $this->kanal,
            'status' => $this->status->value,
            'pesanan' => $this->whenLoaded('pesanan', fn () => $this->pesanan === null ? null : [
                'id' => $this->pesanan->public_id,
                'kode' => $this->pesanan->kode,
            ]),
            'pesan' => AiMessageResource::collection($this->whenLoaded('messages')),
            'eskalasi' => $this->whenLoaded('escalation', fn () => $this->escalation === null ? null : (new AiEscalationResource($this->escalation))->resolve()),
            'mulai_pada' => Time::toApi($this->mulai_pada),
            'terakhir_pada' => Time::toApi($this->terakhir_pada),
        ];
    }
}
