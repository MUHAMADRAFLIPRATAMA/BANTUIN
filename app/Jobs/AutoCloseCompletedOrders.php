<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Pesanan;
use App\Services\Escrow\EscrowService;
use App\Services\Orders\OrderStateMachine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Menutup otomatis pesanan 3x24 jam setelah penyedia menandai selesai bila
 * tidak ada sanggahan (FR-F11, BR-08).
 */
class AutoCloseCompletedOrders implements ShouldQueue
{
    use Queueable;

    public function handle(OrderStateMachine $state, EscrowService $escrow): void
    {
        $hours = (int) config('kampusjasa.orders.auto_close_hours', 72);
        $threshold = now()->subHours($hours);

        Pesanan::query()
            ->where('status', OrderStatus::Selesai->value)
            ->whereNotNull('selesai_pada')
            ->where('selesai_pada', '<=', $threshold)
            ->orderBy('id')
            ->chunkById(100, function ($items) use ($state, $escrow): void {
                foreach ($items as $pesanan) {
                    DB::transaction(function () use ($pesanan, $state, $escrow): void {
                        $fresh = Pesanan::query()->lockForUpdate()->find($pesanan->id);

                        if ($fresh === null || $fresh->status !== OrderStatus::Selesai) {
                            return;
                        }

                        $state->transition(
                            $fresh,
                            OrderStatus::Ditutup,
                            null,
                            'sistem',
                            'Pesanan ditutup otomatis setelah 3x24 jam tanpa sanggahan.',
                            ['ditutup_pada' => now()],
                        );

                        if ($fresh->escrow()->exists()) {
                            $escrow->release($fresh);
                        }
                    });
                }
            });
    }
}
