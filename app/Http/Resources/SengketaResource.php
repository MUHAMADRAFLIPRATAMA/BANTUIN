<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Sengketa;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Sengketa
 */
class SengketaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'alasan_kategori' => $this->alasan_kategori,
            'kronologi' => $this->kronologi,
            'keputusan' => $this->keputusan?->value,
            'nominal_refund' => $this->nominal_refund,
            'catatan_keputusan' => $this->catatan_keputusan,
            'diputus_pada' => Time::toApi($this->diputus_pada),
            'pesanan' => $this->whenLoaded('pesanan', fn () => [
                'id' => $this->pesanan->public_id,
                'kode' => $this->pesanan->kode,
                'total' => (int) $this->pesanan->total,
            ]),
            'pengaju' => $this->whenLoaded('pengaju', fn () => [
                'id' => $this->pengaju->public_id,
                'nama' => $this->pengaju->nama,
            ]),
            'bukti' => SengketaBuktiResource::collection($this->whenLoaded('bukti')),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
