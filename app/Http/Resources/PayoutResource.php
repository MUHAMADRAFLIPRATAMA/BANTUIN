<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Payout;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payout
 */
class PayoutResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'nominal' => (int) $this->nominal,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'referensi_gateway' => $this->referensi_gateway,
            'catatan' => $this->catatan,
            'rekening' => $this->whenLoaded('rekening', fn () => [
                'id' => $this->rekening->public_id,
                'bank' => $this->rekening->bank,
                'nomor_masked' => $this->rekening->nomorMasked(),
                'nama_pemilik' => $this->rekening->nama_pemilik,
            ]),
            'penyedia' => $this->whenLoaded('penyedia', fn () => [
                'id' => $this->penyedia->public_id,
                'nama' => $this->penyedia->nama,
            ]),
            'diproses_pada' => Time::toApi($this->diproses_pada),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
