<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Pesanan;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Menandai pengingat H-1 dan 2 jam sebelum jadwal (FR-F12). Pengiriman
 * notifikasi dilakukan oleh Modul H; job ini menandai agar tidak ganda.
 */
class SendScheduleReminders implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $now = now();

        Pesanan::query()
            ->whereIn('status', [OrderStatus::Diproses->value, OrderStatus::Dikerjakan->value])
            ->whereNull('reminder_h1_pada')
            ->whereBetween('jadwal_mulai', [$now, $now->copy()->addDay()])
            ->update(['reminder_h1_pada' => $now]);

        Pesanan::query()
            ->whereIn('status', [OrderStatus::Diproses->value, OrderStatus::Dikerjakan->value])
            ->whereNull('reminder_h2_pada')
            ->whereBetween('jadwal_mulai', [$now, $now->copy()->addHours(2)])
            ->update(['reminder_h2_pada' => $now]);
    }
}
