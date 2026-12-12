<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use App\Services\FileStorageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class ProviderPublicResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profile = $this->penyediaProfil;
        $files = app(FileStorageService::class);

        return [
            'id' => $this->public_id,
            'nama' => $profile->nama_tampilan,
            'bio' => $profile->bio,
            'foto_url' => $files->signedUrl($profile->foto),
            'status_verifikasi' => $profile->status_verifikasi->value,
            'rating_rata' => $profile->rating_rata,
            'jumlah_ulasan' => $profile->jumlah_ulasan,
            'jumlah_selesai' => $profile->jumlah_selesai,
            'skor_keandalan' => $profile->skor_keandalan,
            'mode_libur' => (bool) $profile->mode_libur,
            'badge_teratas' => (float) $profile->rating_rata >= 4.5 && (int) $profile->jumlah_selesai >= 10,
            'jasa' => JasaResource::collection($this->whenLoaded('jasa')),
            'portofolio' => PortofolioResource::collection($this->whenLoaded('portofolio')),
        ];
    }
}
