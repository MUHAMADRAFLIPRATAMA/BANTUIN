<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Penawaran;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Penawaran
 */
class PenawaranResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'harga' => (int) $this->harga,
            'durasi_menit' => (int) $this->durasi_menit,
            'catatan' => $this->catatan,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'penyedia' => $this->whenLoaded('penyedia', fn () => [
                'id' => $this->penyedia->public_id,
                'nama' => $this->penyedia->penyediaProfil->nama_tampilan,
                'rating_rata' => $this->penyedia->penyediaProfil->rating_rata,
                'jumlah_selesai' => $this->penyedia->penyediaProfil->jumlah_selesai,
                'status_verifikasi' => $this->penyedia->penyediaProfil->status_verifikasi->value,
            ]),
            'permintaan' => $this->whenLoaded('permintaan', fn () => [
                'id' => $this->permintaan->public_id,
                'judul' => $this->permintaan->judul,
                'tenggat' => Time::toApi($this->permintaan->tenggat),
            ]),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
