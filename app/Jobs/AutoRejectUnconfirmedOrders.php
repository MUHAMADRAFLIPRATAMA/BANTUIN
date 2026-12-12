<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Pesanan;
use App\Services\Orders\OrderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Menolak otomatis pesanan yang tidak dikonfirmasi penyedia dalam 15 menit
 * (FR-F03, BR-07). Idempotent: status diperiksa ulang di dalam transaksi.
 */
class AutoRejectUnconfirmedOrders implements ShouldQueue
{
    use Queueable;

    public function handle(OrderService $orders): void
    {
        Pesanan::query()
            ->where('status', OrderStatus::MenungguKonfirmasi->value)
            ->whereNotNull('kadaluarsa_konfirmasi_pada')
            ->where('kadaluarsa_konfirmasi_pada', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($items) use ($orders): void {
                foreach ($items as $pesanan) {
                    DB::transaction(function () use ($pesanan, $orders): void {
                        $fresh = Pesanan::query()->lockForUpdate()->find($pesanan->id);

                        if ($fresh === null || $fresh->status !== OrderStatus::MenungguKonfirmasi) {
                            return;
                        }

                        $orders->cancel(
                            $fresh,
                            null,
                            'sistem',
                            'Pesanan dibatalkan otomatis karena penyedia tidak merespons dalam 15 menit.',
                        );
                    });
                }
            });
    }
}
