<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Pelanggaran;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pelanggaran
 */
class PelanggaranResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'jenis' => $this->jenis,
            'tingkat' => $this->tingkat->value,
            'bukti' => $this->bukti,
            'sumber' => $this->sumber,
            'status' => $this->status,
            'catatan_admin' => $this->catatan_admin,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->public_id,
                'nama' => $this->user->nama,
            ]),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
