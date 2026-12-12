<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\AccountAnonymizer;
use App\Services\AuditLogger;
use App\Support\Settings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Anonimisasi akun tidak aktif lebih dari dua tahun tanpa kewajiban transaksi
 * (FR-A08, NFR-14, UU PDP).
 */
class PurgeInactiveAccounts implements ShouldQueue
{
    use Queueable;

    public function handle(AccountAnonymizer $anonymizer, AuditLogger $audit): void
    {
        $days = (int) Settings::get('retention.inactive_account_days', 730);
        $cutoff = now()->subDays($days);

        $activeStatuses = [
            OrderStatus::MenungguKonfirmasi->value,
            OrderStatus::MenungguBayar->value,
            OrderStatus::Diproses->value,
            OrderStatus::Dikerjakan->value,
            OrderStatus::Selesai->value,
            OrderStatus::Sengketa->value,
            OrderStatus::Dibekukan->value,
        ];

        User::query()
            ->whereNull('dihapus_pada')
            ->where(function ($query) use ($cutoff): void {
                $query->where('terakhir_aktif_pada', '<', $cutoff)
                    ->orWhere(function ($inner) use ($cutoff): void {
                        $inner->whereNull('terakhir_aktif_pada')->where('created_at', '<', $cutoff);
                    });
            })
            ->orderBy('id')
            ->chunkById(50, function ($users) use ($anonymizer, $audit, $activeStatuses, $days): void {
                foreach ($users as $user) {
                    $hasActive = Pesanan::query()
                        ->where(function ($query) use ($user): void {
                            $query->where('user_id', $user->id)->orWhere('penyedia_id', $user->id);
                        })
                        ->whereIn('status', $activeStatuses)
                        ->exists();

                    if ($hasActive) {
                        continue;
                    }

                    $anonymizer->anonymize($user);

                    $audit->log('retensi.anonimisasi_akun', 'users', $user->id, null, [
                        'alasan' => 'Tidak aktif lebih dari '.$days.' hari.',
                    ]);
                }
            });
    }
}
