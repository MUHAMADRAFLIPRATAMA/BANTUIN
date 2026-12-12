<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OfferStatus;
use App\Enums\RequestStatus;
use App\Models\PermintaanJasa;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Menandai permintaan jasa kedaluwarsa dan menggugurkan penawaran yang belum
 * diterima (FR-E06).
 */
class ExpireServiceRequests implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        PermintaanJasa::query()
            ->where('status', RequestStatus::Terbuka->value)
            ->where('tenggat', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($items): void {
                foreach ($items as $permintaan) {
                    DB::transaction(function () use ($permintaan): void {
                        $fresh = PermintaanJasa::query()->lockForUpdate()->find($permintaan->id);

                        if ($fresh === null || $fresh->status !== RequestStatus::Terbuka) {
                            return;
                        }

                        $fresh->forceFill(['status' => RequestStatus::Kedaluwarsa])->save();

                        $fresh->penawaran()
                            ->where('status', OfferStatus::Menunggu->value)
                            ->update(['status' => OfferStatus::Gugur->value]);
                    });
                }
            });
    }
}
