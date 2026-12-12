<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Verifikasi;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Verifikasi
 */
class VerifikasiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'catatan_admin' => $this->catatan_admin,
            'diajukan_pada' => Time::toApi($this->created_at),
            'diperiksa_pada' => Time::toApi($this->diperiksa_pada),
            'pengguna' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->public_id,
                'nama' => $this->user->nama,
                'email' => $this->user->email,
                'email_kampus' => (bool) $this->user->email_kampus,
            ]),
            'pemeriksa' => $this->whenLoaded('pemeriksa', fn () => $this->pemeriksa === null ? null : [
                'id' => $this->pemeriksa->public_id,
                'nama' => $this->pemeriksa->nama,
            ]),
        ];
    }
}
