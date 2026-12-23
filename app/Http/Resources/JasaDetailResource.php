<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Jasa;
use Illuminate\Http\Request;

/**
 * @mixin Jasa
 */
class JasaDetailResource extends JasaResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $base = parent::toArray($request);

        return $base + [
            'opsi' => $this->whenLoaded('opsi', fn () => $this->opsi->map(fn ($opsi): array => [
                'id' => $opsi->id,
                'nama' => $opsi->nama,
                'harga_tambahan' => (int) $opsi->harga_tambahan,
            ])->all()),
            'jadwal' => $this->whenLoaded('jadwal', fn () => $this->jadwal->map(fn ($jadwal): array => [
                'id' => $jadwal->id,
                'hari' => (int) $jadwal->hari,
                'jam_mulai' => substr((string) $jadwal->jam_mulai, 0, 5),
                'jam_selesai' => substr((string) $jadwal->jam_selesai, 0, 5),
                'kuota' => (int) $jadwal->kuota,
            ])->all()),
            'area' => $this->whenLoaded('area', fn () => $this->area->map(fn ($area): array => [
                'zona' => $area->zona === null ? null : [
                    'id' => $area->zona->public_id,
                    'nama' => $area->zona->nama,
                ],
                'titik_temu' => $area->titikTemu === null ? null : [
                    'id' => $area->titikTemu->public_id,
                    'nama' => $area->titikTemu->nama,
                    'lat' => (float) $area->titikTemu->lat,
                    'lng' => (float) $area->titikTemu->lng,
                ],
            ])->all()),
            'zona_ids' => $this->whenLoaded('area', fn () => $this->area
                ->map(fn ($area): ?string => $area->zona?->public_id)
                ->filter()
                ->unique()
                ->values()
                ->all()),
            'titik_temu_ids' => $this->whenLoaded('area', fn () => $this->area
                ->map(fn ($area): ?string => $area->titikTemu?->public_id)
                ->filter()
                ->unique()
                ->values()
                ->all()),
        ];
    }
}
