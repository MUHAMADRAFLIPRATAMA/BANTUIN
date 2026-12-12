<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\MutasiSaldo;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MutasiSaldo
 */
class MutasiSaldoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipe' => $this->tipe->value,
            'tipe_label' => $this->tipe->label(),
            'nominal' => (int) $this->nominal,
            'referensi_id' => $this->referensi_id,
            'keterangan' => $this->keterangan,
            'waktu' => Time::toApi($this->created_at),
        ];
    }
}
