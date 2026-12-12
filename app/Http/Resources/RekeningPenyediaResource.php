<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\RekeningPenyedia;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RekeningPenyedia
 */
class RekeningPenyediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'bank' => $this->bank,
            'nomor_masked' => $this->nomorMasked(),
            'nama_pemilik' => $this->nama_pemilik,
            'status_cocok' => $this->status_cocok->value,
            'status_cocok_label' => $this->status_cocok->label(),
            'dikonfirmasi_admin' => (bool) $this->dikonfirmasi_admin,
            'dikonfirmasi_pada' => Time::toApi($this->dikonfirmasi_pada),
            'catatan_admin' => $this->catatan_admin,
            'aktif' => (bool) $this->aktif,
            'penyedia' => $this->whenLoaded('penyedia', fn () => [
                'id' => $this->penyedia->public_id,
                'nama' => $this->penyedia->nama,
            ]),
        ];
    }
}
