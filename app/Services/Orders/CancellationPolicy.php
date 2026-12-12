<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\PaymentStatus;
use App\Models\Pesanan;
use App\Support\Rupiah;

/**
 * Matriks pembatalan Bab 7.6 dan BR-05/BR-06.
 */
final class CancellationPolicy
{
    /**
     * @return array{refund: int, kompensasi: int, aturan: string}
     */
    public function forUserCancel(Pesanan $pesanan): array
    {
        if ($pesanan->status_bayar !== PaymentStatus::Berhasil) {
            return ['refund' => 0, 'kompensasi' => 0, 'aturan' => 'belum_dibayar'];
        }

        $hoursUntilSchedule = now()->diffInMinutes($pesanan->jadwal_mulai, false) / 60;

        if ($hoursUntilSchedule >= 24) {
            return ['refund' => $pesanan->total, 'kompensasi' => 0, 'aturan' => 'lebih_24_jam'];
        }

        $half = intdiv($pesanan->total, 2);
        $commission = Rupiah::percentOf($half, $pesanan->komisi_persen);

        return [
            'refund' => $half,
            'kompensasi' => max(0, $half - $commission),
            'aturan' => 'kurang_24_jam',
        ];
    }

    /**
     * @return array{refund: int, kompensasi: int, aturan: string}
     */
    public function forProviderCancel(Pesanan $pesanan): array
    {
        return [
            'refund' => $pesanan->status_bayar === PaymentStatus::Berhasil ? $pesanan->total : 0,
            'kompensasi' => 0,
            'aturan' => 'pembatalan_penyedia',
        ];
    }

    /**
     * @return array{refund: int, kompensasi: int, aturan: string}
     */
    public function forSystemCancel(Pesanan $pesanan): array
    {
        return [
            'refund' => $pesanan->status_bayar === PaymentStatus::Berhasil ? $pesanan->total : 0,
            'kompensasi' => 0,
            'aturan' => 'pembatalan_sistem',
        ];
    }
}
