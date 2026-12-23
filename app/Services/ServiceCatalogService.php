<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\JadwalJasa;
use App\Models\Jasa;
use App\Models\Kategori;
use App\Models\TitikTemu;
use App\Support\Time;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Pencarian dan penemuan jasa (Modul D). Pencarian hanya menampilkan jasa
 * aktif dari penyedia terverifikasi yang tidak sedang libur (BR-10).
 */
final class ServiceCatalogService
{
    /**
     * @param  array{q?: string|null, kategori?: string|null, harga_min?: int|null, harga_max?: int|null, rating_min?: float|null, jarak_max?: float|null, lat?: float|null, lng?: float|null, titik_temu?: string|null, tersedia_hari_ini?: bool|null, terverifikasi?: bool|null, sort?: string|null, per_page?: int|null}  $filters
     * @return LengthAwarePaginator<int, Jasa>
     */
    public function search(array $filters): LengthAwarePaginator
    {
        $lat = isset($filters['lat']) ? (float) $filters['lat'] : null;
        $lng = isset($filters['lng']) ? (float) $filters['lng'] : null;

        if ((! isset($filters['lat']) || ! isset($filters['lng'])) && ! empty($filters['titik_temu'])) {
            $point = TitikTemu::query()->where('public_id', $filters['titik_temu'])->first();

            if ($point !== null) {
                $lat = (float) $point->lat;
                $lng = (float) $point->lng;
            }
        }

        $query = Jasa::query()
            ->tampilPublik()
            ->with(['kategori', 'foto', 'penyedia.penyediaProfil'])
            ->join('kategori', 'kategori.id', '=', 'jasa.kategori_id')
            ->join('users', 'users.id', '=', 'jasa.penyedia_id')
            ->leftJoin('penyedia_profil', 'penyedia_profil.user_id', '=', 'users.id')
            ->select('jasa.*');

        if (! empty($filters['q'])) {
            $term = '%'.trim((string) $filters['q']).'%';

            $query->where(function ($builder) use ($term): void {
                $builder->whereLike('jasa.judul', $term)
                    ->orWhereLike('jasa.deskripsi', $term)
                    ->orWhereLike('kategori.nama', $term)
                    ->orWhereLike('users.nama', $term)
                    ->orWhereLike('penyedia_profil.nama_tampilan', $term);
            });
        }

        if (! empty($filters['kategori'])) {
            $query->where('kategori.slug', $filters['kategori']);
        }

        if (isset($filters['harga_min'])) {
            $query->where('jasa.harga', '>=', (int) $filters['harga_min']);
        }

        if (isset($filters['harga_max'])) {
            $query->where('jasa.harga', '<=', (int) $filters['harga_max']);
        }

        if (isset($filters['rating_min'])) {
            $query->whereRaw('COALESCE(penyedia_profil.rating_rata, 0) >= ?', [(float) $filters['rating_min']]);
        }

        if (! empty($filters['tersedia_hari_ini'])) {
            $query->whereHas('jadwal', fn ($jadwal) => $jadwal->where('hari', Time::nowWib()->dayOfWeekIso));
        }

        $distanceSql = null;
        $distanceBindings = [];

        if ($lat !== null && $lng !== null) {
            $distanceSql = $this->distanceSubquerySql();
            $distanceBindings = [$lat, $lat, $lng];

            $query->selectRaw($distanceSql.' as jarak_km', $distanceBindings);

            if (isset($filters['jarak_max'])) {
                $radiusSql = $this->distanceExpressionSql();

                $query->whereExists(function ($sub) use ($radiusSql, $distanceBindings, $filters): void {
                    $sub->selectRaw('1')
                        ->from('jasa_area')
                        ->leftJoin('titik_temu', 'titik_temu.id', '=', 'jasa_area.titik_temu_id')
                        ->leftJoin('zona_layanan', 'zona_layanan.id', '=', 'jasa_area.zona_id')
                        ->whereColumn('jasa_area.jasa_id', 'jasa.id')
                        ->whereRaw($radiusSql.' <= CAST(? AS REAL)', [...$distanceBindings, (float) $filters['jarak_max']]);
                });
            }
        }

        $sort = $filters['sort'] ?? 'relevansi';

        match ($sort) {
            'harga_asc' => $query->orderBy('jasa.harga'),
            'harga_desc' => $query->orderByDesc('jasa.harga'),
            'rating_desc' => $query->orderByDesc('penyedia_profil.rating_rata'),
            'terlaris' => $query->orderByDesc('jasa.jumlah_dipesan'),
            'jarak' => $distanceSql !== null
                ? $query->orderByRaw($distanceSql.' asc', $distanceBindings)
                : $query->orderByDesc('jasa.jumlah_dipesan'),
            default => $query->orderByDesc('jasa.jumlah_dipesan')->orderByDesc('penyedia_profil.rating_rata'),
        };

        $perPage = min(50, max(1, (int) ($filters['per_page'] ?? 20)));

        return $query->paginate($perPage);
    }

    /**
     * @return array<int, string>
     */
    public function suggestions(string $term): array
    {
        $like = '%'.trim($term).'%';

        $titles = Jasa::query()
            ->tampilPublik()
            ->whereLike('judul', $like)
            ->distinct()
            ->orderBy('judul')
            ->limit(8)
            ->pluck('judul')
            ->all();

        $categories = Kategori::query()
            ->where('aktif', true)
            ->whereLike('nama', $like)
            ->orderBy('nama')
            ->limit(4)
            ->pluck('nama')
            ->all();

        return array_values(array_unique([...$titles, ...$categories]));
    }

    public function detail(Jasa $jasa): Jasa
    {
        $jasa->increment('dilihat');

        return $jasa->load([
            'kategori',
            'foto',
            'opsi',
            'jadwal',
            'area.zona',
            'area.titikTemu',
            'penyedia.penyediaProfil',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function availability(Jasa $jasa, CarbonInterface $date): array
    {
        $localDate = CarbonImmutable::instance($date)
            ->setTimezone((string) config('kampusjasa.display_timezone', 'Asia/Jakarta'));

        $slots = JadwalJasa::query()
            ->where('jasa_id', $jasa->id)
            ->where('hari', (int) $localDate->format('N'))
            ->orderBy('jam_mulai')
            ->get();

        return $slots->map(fn (JadwalJasa $slot): array => [
            'jadwal_id' => $slot->id,
            'jam_mulai' => substr((string) $slot->jam_mulai, 0, 5),
            'jam_selesai' => substr((string) $slot->jam_selesai, 0, 5),
            'kuota' => (int) $slot->kuota,
        ])->all();
    }

    private function distanceExpressionSql(): string
    {
        $least = DB::getDriverName() === 'sqlite' ? 'MIN' : 'LEAST';

        return '6371 * 2 * asin('.$least.'(1.0, sqrt('
            .'power(sin(radians(COALESCE(titik_temu.lat, zona_layanan.pusat_lat) - ?) / 2), 2)'
            .' + cos(radians(?)) * cos(radians(COALESCE(titik_temu.lat, zona_layanan.pusat_lat)))'
            .' * power(sin(radians(COALESCE(titik_temu.lng, zona_layanan.pusat_lng) - ?) / 2), 2)'
            .')))';
    }

    private function distanceSubquerySql(): string
    {
        $expression = $this->distanceExpressionSql();

        return '(SELECT MIN('.$expression.')'
            .' FROM jasa_area'
            .' LEFT JOIN titik_temu ON titik_temu.id = jasa_area.titik_temu_id'
            .' LEFT JOIN zona_layanan ON zona_layanan.id = jasa_area.zona_id'
            .' WHERE jasa_area.jasa_id = jasa.id)';
    }
}
