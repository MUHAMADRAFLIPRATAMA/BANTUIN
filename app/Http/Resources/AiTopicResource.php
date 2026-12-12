<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AiTopicBlock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiTopicBlock
 */
class AiTopicResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'topik' => $this->topik,
            'aktif' => (bool) $this->aktif,
            'alasan' => $this->alasan,
        ];
    }
}
