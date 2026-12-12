<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\AiMessage;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\Settings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/**
 * Peringatan 80 persen anggaran token bulanan (NFR-31).
 */
class CheckAiBudget implements ShouldQueue
{
    use Queueable;

    public function handle(NotificationService $notifications): void
    {
        $budget = (int) Settings::get('ai.monthly_budget_idr', 500000);

        if ($budget <= 0) {
            return;
        }

        $spent = (int) AiMessage::query()
            ->whereBetween('dibuat_pada', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('biaya_idr');

        if ($spent < (int) floor($budget * 0.8)) {
            return;
        }

        $key = 'ai:budget-warning:'.now()->format('Y-m-d');

        if (Cache::has($key)) {
            return;
        }

        Cache::put($key, true, now()->addDay());

        User::query()->where('role_aktif', 'admin')->where('status', 'aktif')->chunkById(50, function ($admins) use ($notifications, $spent, $budget): void {
            foreach ($admins as $admin) {
                $notifications->notify(
                    $admin,
                    'biaya_ai',
                    'Peringatan Anggaran AI',
                    'Biaya model AI bulan ini Rp'.number_format($spent, 0, ',', '.').' telah mencapai 80% anggaran Rp'.number_format($budget, 0, ',', '.').'.',
                );
            }
        });
    }
}
