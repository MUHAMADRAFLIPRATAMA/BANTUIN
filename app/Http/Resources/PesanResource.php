<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Pesan;
use App\Services\FileStorageService;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pesan
 */
class PesanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'isi' => $this->isi,
            'lampiran_url' => app(FileStorageService::class)->signedUrl($this->lampiran_path),
            'pengirim' => $this->whenLoaded('pengirim', fn () => [
                'id' => $this->pengirim->public_id,
                'nama' => $this->pengirim->nama,
            ]),
            'dibaca_pada' => Time::toApi($this->dibaca_pada),
            'ditandai_pelanggaran' => (bool) $this->ditandai_pelanggaran,
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
