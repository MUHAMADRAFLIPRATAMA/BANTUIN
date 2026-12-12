<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Rekonsiliasi;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Rekonsiliasi
 */
class RekonsiliasiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'tanggal' => $this->tanggal->toDateString(),
            'vendor' => $this->vendor,
            'total_gateway' => (int) $this->total_gateway,
            'total_internal' => (int) $this->total_internal,
            'selisih' => (int) $this->selisih,
            'status' => $this->status->value,
            'catatan' => $this->catatan,
            'selisih_items' => $this->whenLoaded('selisihItems', fn () => $this->selisihItems->map(fn ($item): array => [
                'referensi_gateway' => $item->referensi_gateway,
                'nominal_gateway' => (int) $item->nominal_gateway,
                'nominal_internal' => (int) $item->nominal_internal,
                'jenis' => $item->jenis,
            ])->all()),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
