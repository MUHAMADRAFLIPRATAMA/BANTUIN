<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pengumuman ke segmen pengguna (FR-K13).
 */
final class AnnouncementService
{
    /**
     * @return Collection<int, mixed>
     */
    public function recipients(Pengumuman $pengumuman): Collection
    {
        return match ($pengumuman->segmen) {
            'penyedia' => User::query()
                ->where('punya_peran_penyedia', true)
                ->orWhere('role_aktif', 'jasa')
                ->pluck('id'),
            'pemesan' => DB::table('pesanan')->distinct()->pluck('user_id'),
            'pesanan_aktif' => DB::table('pesanan')
                ->whereIn('status', ['MENUNGGU_KONFIRMASI', 'MENUNGGU_BAYAR', 'DIPROSES', 'DIKERJAKAN', 'SELESAI', 'SENGKETA'])
                ->get()
                ->flatMap(fn (object $row): array => [$row->user_id, $row->penyedia_id])
                ->unique()
                ->values(),
            default => User::query()->pluck('id'),
        };
    }
}
