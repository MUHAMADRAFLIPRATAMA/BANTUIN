<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Pengumuman;
use App\Models\User;
use App\Services\AnnouncementService;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendAnnouncementNotifications implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $pengumumanId) {}

    public function handle(AnnouncementService $announcements, NotificationService $notifications): void
    {
        $pengumuman = Pengumuman::query()->find($this->pengumumanId);

        if ($pengumuman === null || ! $pengumuman->aktif) {
            return;
        }

        $ids = $announcements->recipients($pengumuman);

        User::query()
            ->whereIn('id', $ids)
            ->where('status', 'aktif')
            ->orderBy('id')
            ->chunkById(200, function ($users) use ($pengumuman, $notifications): void {
                foreach ($users as $user) {
                    $notifications->notify(
                        $user,
                        'pengumuman',
                        $pengumuman->judul,
                        $pengumuman->isi,
                        ['pengumuman_id' => $pengumuman->public_id],
                    );
                }
            });
    }
}
