<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DisputeDecision;
use App\Enums\OrderStatus;
use App\Models\PenyediaProfil;
use App\Models\Pesanan;
use App\Models\Sengketa;
use App\Models\User;

/**
 * Skor keandalan penyedia dari pesanan selesai, pembatalan oleh penyedia,
 * keterlambatan, dan sengketa yang dimenangkan pembeli (FR-B10).
 */
final class ReliabilityService
{
    public function recompute(User $provider): PenyediaProfil
    {
        $profile = PenyediaProfil::query()->firstOrCreate(
            ['user_id' => $provider->id],
            ['nama_tampilan' => $provider->nama],
        );

        $completed = Pesanan::query()
            ->where('penyedia_id', $provider->id)
            ->where('status', OrderStatus::Ditutup->value)
            ->count();

        $providerCancellations = Pesanan::query()
            ->where('penyedia_id', $provider->id)
            ->where('status', OrderStatus::Dibatalkan->value)
            ->where('dibatalkan_oleh', $provider->id)
            ->count();

        $late = Pesanan::query()
            ->where('penyedia_id', $provider->id)
            ->where('status', OrderStatus::Ditutup->value)
            ->whereNotNull('selesai_pada')
            ->whereColumn('selesai_pada', '>', 'jadwal_mulai')
            ->count();

        $disputesLost = Sengketa::query()
            ->join('pesanan', 'pesanan.id', '=', 'sengketa.pesanan_id')
            ->where('pesanan.penyedia_id', $provider->id)
            ->whereIn('sengketa.keputusan', [
                DisputeDecision::RefundPenuh->value,
                DisputeDecision::RefundSebagian->value,
            ])
            ->count();

        $score = 100
            - ($providerCancellations * 5)
            - ($disputesLost * 10)
            - ($late * 2)
            + min(10, $completed);

        $profile->forceFill([
            'skor_keandalan' => max(0, min(100, $score)),
            'jumlah_selesai' => $completed,
        ])->save();

        return $profile;
    }
}
