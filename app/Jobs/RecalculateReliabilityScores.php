<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\User;
use App\Services\ReliabilityService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Menghitung ulang skor keandalan penyedia (FR-B10).
 */
class RecalculateReliabilityScores implements ShouldQueue
{
    use Queueable;

    public function handle(ReliabilityService $reliability): void
    {
        User::query()
            ->where('punya_peran_penyedia', true)
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($reliability): void {
                foreach ($users as $user) {
                    $reliability->recompute($user);
                }
            });
    }
}
