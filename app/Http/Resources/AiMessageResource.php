<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AiMessage;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiMessage
 */
class AiMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'peran' => $this->peran->value,
            'isi' => $this->isi,
            'intent' => $this->intent,
            'artikel_rujukan' => $this->artikel_rujukan ?? [],
            'skor_keyakinan' => $this->skor_keyakinan,
            'guardrail_flag' => $this->guardrail_flag,
            'token_masuk' => (int) $this->token_masuk,
            'token_keluar' => (int) $this->token_keluar,
            'biaya_idr' => (int) $this->biaya_idr,
            'latency_ms' => $this->latency_ms,
            'ditandai_salah' => (bool) $this->ditandai_salah,
            'dibuat_pada' => Time::toApi($this->dibuat_pada),
        ];
    }
}
