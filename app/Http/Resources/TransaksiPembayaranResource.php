<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TransaksiPembayaran;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TransaksiPembayaran
 */
class TransaksiPembayaranResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'vendor' => $this->vendor,
            'referensi_gateway' => $this->referensi_gateway,
            'metode' => $this->metode->value,
            'metode_label' => $this->metode->label(),
            'nominal' => (int) $this->nominal,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_url' => $this->payment_url,
            'kedaluwarsa_pada' => Time::toApi($this->kedaluwarsa_pada),
            'dibayar_pada' => Time::toApi($this->dibayar_pada),
            'biaya_mdr' => (int) $this->biaya_mdr,
            'pesanan' => $this->whenLoaded('pesanan', fn () => [
                'id' => $this->pesanan->public_id,
                'kode' => $this->pesanan->kode,
            ]),
        ];
    }
}
