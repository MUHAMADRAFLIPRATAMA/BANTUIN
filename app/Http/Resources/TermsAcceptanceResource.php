<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TermsAcceptance;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TermsAcceptance
 */
class TermsAcceptanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'nomor_versi' => $this->whenLoaded('versi', fn () => $this->versi?->nomor_versi),
            'konteks' => $this->konteks->value,
            'diterima_pada' => Time::toApi($this->diterima_pada),
            'ip' => $this->ip,
            'user_agent' => $this->user_agent,
        ];
    }
}
