<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\SanctionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Mengakhiri sanksi yang masa berlakunya habis dan memulihkan status akun.
 */
class ExpireSanctions implements ShouldQueue
{
    use Queueable;

    public function handle(SanctionService $sanctions): void
    {
        $sanctions->expireEndedSanctions();
    }
}
