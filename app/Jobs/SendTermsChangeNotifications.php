<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\TermsVersion;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\Time;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Pemberitahuan perubahan S&K minimal 7 hari sebelum berlaku (FR-M11).
 */
class SendTermsChangeNotifications implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $termsVersionId) {}

    public function handle(NotificationService $notifications): void
    {
        $version = TermsVersion::query()->find($this->termsVersionId);

        if ($version === null) {
            return;
        }

        User::query()
            ->where('status', 'aktif')
            ->whereNull('dihapus_pada')
            ->orderBy('id')
            ->chunkById(200, function ($users) use ($version, $notifications): void {
                foreach ($users as $user) {
                    $notifications->notify(
                        $user,
                        'terms',
                        'Pembaruan Syarat dan Ketentuan',
                        'Syarat dan Ketentuan versi '.$version->nomor_versi.' akan berlaku pada '
                            .Time::toApi($version->berlaku_dari)
                            .'. Anda perlu menyetujui versi baru sebelum transaksi berikutnya.',
                        ['terms_version_id' => $version->public_id],
                    );
                }
            });
    }
}
