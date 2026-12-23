<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Pesanan;
use App\Services\FileStorageService;
use App\Support\Time;
use Illuminate\Http\Request;

/**
 * @mixin Pesanan
 */
class PesananDetailResource extends PesananResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $base = parent::toArray($request);
        $files = app(FileStorageService::class);

        return $base + [
            'perubahan_jadwals' => $this->whenLoaded(
                'perubahanJadwals',
                fn () => PerubahanJadwalResource::collection($this->perubahanJadwals)->resolve(),
            ),
            'ulasan' => $this->whenLoaded('ulasan', fn () => $this->ulasan === null
                ? null
                : (new UlasanResource($this->ulasan))->resolve()),
            'sengketa' => $this->whenLoaded('sengketa', fn () => $this->sengketa === null
                ? null
                : (new SengketaResource($this->sengketa))->resolve()),
            'opsi' => $this->whenLoaded('opsi', fn () => $this->opsi->map(fn ($opsi): array => [
                'id' => $opsi->id,
                'nama' => $opsi->nama,
                'harga' => (int) $opsi->harga,
            ])->all()),
            'foto_urls' => $this->whenLoaded('foto', fn () => $this->foto
                ->map(fn ($foto): ?string => $files->signedUrl($foto->path))
                ->filter()
                ->values()
                ->all()),
            'linimasa' => $this->whenLoaded('log', fn () => StatusPesananLogResource::collection($this->log)->resolve()),
            'refund_diminta' => (int) $this->refund_diminta,
            'kompensasi_penyedia' => (int) $this->kompensasi_penyedia,
            'alasan_batal' => $this->alasan_batal,
            'kadaluarsa_konfirmasi_pada' => Time::toApi($this->kadaluarsa_konfirmasi_pada),
            'kadaluarsa_bayar_pada' => Time::toApi($this->kadaluarsa_bayar_pada),
            'diterima_pada' => Time::toApi($this->diterima_pada),
            'dikerjakan_pada' => Time::toApi($this->dikerjakan_pada),
            'selesai_pada' => Time::toApi($this->selesai_pada),
            'ditutup_pada' => Time::toApi($this->ditutup_pada),
            'dibatalkan_pada' => Time::toApi($this->dibatalkan_pada),
        ];
    }
}
