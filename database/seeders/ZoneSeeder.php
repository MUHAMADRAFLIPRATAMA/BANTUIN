<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\TitikTemu;
use App\Models\ZonaLayanan;
use Illuminate\Database\Seeder;

class ZoneSeeder extends Seeder
{
    public function run(): void
    {
        $centerLat = (float) config('kampusjasa.kampus.pusat_lat', -6.2);
        $centerLng = (float) config('kampusjasa.kampus.pusat_lng', 106.816666);

        $zona = ZonaLayanan::query()->updateOrCreate(
            ['nama' => 'Zona Kampus Utama'],
            [
                'tipe' => 'kampus',
                'pusat_lat' => $centerLat,
                'pusat_lng' => $centerLng,
                'radius_m' => (int) config('kampusjasa.kampus.radius_m', 3000),
                'aktif' => true,
            ],
        );

        $points = [
            ['nama' => 'Gerbang Utama', 'alamat' => 'Gerbang utama kampus', 'lat' => $centerLat + 0.0040, 'lng' => $centerLng],
            ['nama' => 'Perpustakaan', 'alamat' => 'Gedung perpustakaan pusat', 'lat' => $centerLat + 0.0015, 'lng' => $centerLng + 0.0020],
            ['nama' => 'Kantin', 'alamat' => 'Area kantin mahasiswa', 'lat' => $centerLat - 0.0010, 'lng' => $centerLng + 0.0010],
            ['nama' => 'Masjid Kampus', 'alamat' => 'Masjid di dalam kampus', 'lat' => $centerLat + 0.0020, 'lng' => $centerLng - 0.0025],
        ];

        foreach ($points as $point) {
            TitikTemu::query()->updateOrCreate(
                ['zona_id' => $zona->id, 'nama' => $point['nama']],
                [
                    'alamat' => $point['alamat'],
                    'lat' => $point['lat'],
                    'lng' => $point['lng'],
                    'aktif' => true,
                ],
            );
        }
    }
}
