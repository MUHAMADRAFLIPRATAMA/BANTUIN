<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Ulasan;
use App\Services\FileStorageService;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Ulasan
 */
class UlasanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'rating' => (int) $this->rating,
            'komentar' => $this->komentar,
            'foto_url' => app(FileStorageService::class)->signedUrl($this->foto_path),
            'tags' => $this->tags,
            'balasan' => $this->balasan,
            'dibalas_pada' => Time::toApi($this->dibalas_pada),
            'disembunyikan' => (bool) $this->disembunyikan,
            'penulis' => $this->whenLoaded('penulis', fn () => [
                'nama' => $this->penulis->nama,
            ]),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
