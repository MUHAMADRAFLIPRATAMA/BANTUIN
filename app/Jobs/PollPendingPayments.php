<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Payment\PaymentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Polling status pembayaran terlambat sebagai cadangan webhook (FR-G17).
 */
class PollPendingPayments implements ShouldQueue
{
    use Queueable;

    public function handle(PaymentService $payments): void
    {
        $payments->pollPending();
    }
}
