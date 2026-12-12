<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Percakapan;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Percakapan
 */
class PercakapanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'ditutup_pada' => Time::toApi($this->ditutup_pada),
        ];
    }
}
