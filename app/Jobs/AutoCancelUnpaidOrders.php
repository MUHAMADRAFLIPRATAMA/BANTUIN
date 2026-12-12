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
 * Membatalkan otomatis pesanan yang tidak dibayar dalam 60 menit setelah
 * diterima penyedia (FR-F13, BR-07).
 */
class AutoCancelUnpaidOrders implements ShouldQueue
{
    use Queueable;

    public function handle(OrderService $orders): void
    {
        Pesanan::query()
            ->where('status', OrderStatus::MenungguBayar->value)
            ->whereNotNull('kadaluarsa_bayar_pada')
            ->where('kadaluarsa_bayar_pada', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($items) use ($orders): void {
                foreach ($items as $pesanan) {
                    DB::transaction(function () use ($pesanan, $orders): void {
                        $fresh = Pesanan::query()->lockForUpdate()->find($pesanan->id);

                        if ($fresh === null || $fresh->status !== OrderStatus::MenungguBayar) {
                            return;
                        }

                        $orders->cancel(
                            $fresh,
                            null,
                            'sistem',
                            'Pesanan dibatalkan otomatis karena pembayaran tidak diterima dalam 60 menit.',
                        );
                    });
                }
            });
    }
}
