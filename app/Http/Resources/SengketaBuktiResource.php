<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SengketaBukti;
use App\Services\FileStorageService;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SengketaBukti
 */
class SengketaBuktiResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'url' => app(FileStorageService::class)->signedUrl($this->path),
            'keterangan' => $this->keterangan,
            'pengunggah_id' => $this->pengunggah_id,
            'diunggah_pada' => Time::toApi($this->created_at),
        ];
    }
}
