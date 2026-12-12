<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Notifikasi;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Notifikasi
 */
class NotifikasiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'tipe' => $this->tipe,
            'judul' => $this->judul,
            'isi' => $this->isi,
            'data' => $this->data,
            'dibaca_pada' => Time::toApi($this->dibaca_pada),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
