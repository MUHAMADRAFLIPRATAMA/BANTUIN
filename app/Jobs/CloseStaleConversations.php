<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ConversationStatus;
use App\Enums\OrderStatus;
use App\Models\Percakapan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Menutup percakapan 7 hari setelah pesanan ditutup; riwayat tetap dibaca
 * (FR-H03).
 */
class CloseStaleConversations implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $days = (int) config('kampusjasa.orders.chat_close_after_order_closed_days', 7);
        $threshold = now()->subDays($days);

        Percakapan::query()
            ->where('status', ConversationStatus::Aktif->value)
            ->whereHas('pesanan', function ($query) use ($threshold): void {
                $query->where('status', OrderStatus::Ditutup->value)
                    ->whereNotNull('ditutup_pada')
                    ->where('ditutup_pada', '<=', $threshold);
            })
            ->update([
                'status' => ConversationStatus::Ditutup->value,
                'ditutup_pada' => now(),
            ]);
    }
}
