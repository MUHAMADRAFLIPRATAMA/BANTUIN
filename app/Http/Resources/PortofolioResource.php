<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Portofolio;
use App\Services\FileStorageService;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Portofolio
 */
class PortofolioResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'judul' => $this->judul,
            'deskripsi' => $this->deskripsi,
            'foto_url' => app(FileStorageService::class)->signedUrl($this->foto),
            'urutan' => (int) $this->urutan,
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
