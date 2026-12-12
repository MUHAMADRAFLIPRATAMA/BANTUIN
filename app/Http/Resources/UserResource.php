<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use App\Services\FileStorageService;
use App\Support\Time;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $files = app(FileStorageService::class);

        return [
            'id' => $this->public_id,
            'nama' => $this->nama,
            'email' => $this->email,
            'no_whatsapp' => $this->no_whatsapp,
            'role_aktif' => $this->role_aktif->value,
            'punya_peran_penyedia' => (bool) $this->punya_peran_penyedia,
            'status' => $this->status->value,
            'email_terverifikasi' => $this->email_verified_at !== null,
            'email_kampus' => (bool) $this->email_kampus,
            'email_kampus_domain' => $this->email_kampus_domain,
            'foto_url' => $files->signedUrl($this->foto),
            'bio' => $this->bio,
            'profil_penyedia' => $this->whenLoaded('penyediaProfil', fn () => $this->penyediaProfil === null ? null : [
                'id' => $this->penyediaProfil->public_id,
                'nama_tampilan' => $this->penyediaProfil->nama_tampilan,
                'status_verifikasi' => $this->penyediaProfil->status_verifikasi->value,
                'rating_rata' => $this->penyediaProfil->rating_rata,
                'jumlah_selesai' => $this->penyediaProfil->jumlah_selesai,
                'skor_keandalan' => $this->penyediaProfil->skor_keandalan,
            ]),
            'terakhir_aktif_pada' => Time::toApi($this->terakhir_aktif_pada),
            'dibuat_pada' => Time::toApi($this->created_at),
        ];
    }
}
