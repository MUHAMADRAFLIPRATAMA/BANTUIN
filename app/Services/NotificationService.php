<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\NotificationMail;
use App\Models\Notifikasi;
use App\Models\PreferensiNotifikasi;
use App\Models\User;
use App\Services\Notification\WhatsApp\WhatsAppManager;
use Illuminate\Support\Facades\Mail;

/**
 * Notifikasi dalam aplikasi, email, dan WhatsApp (adapter opsional).
 * FR-H04, FR-H05, FR-H06, FR-H07.
 */
final class NotificationService
{
    public function __construct(private readonly WhatsAppManager $whatsapp) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function notify(
        User $user,
        string $tipe,
        string $judul,
        string $isi,
        array $data = [],
    ): ?Notifikasi {
        $notifikasi = null;

        if ($this->enabled($user, 'in_app', $tipe)) {
            $notifikasi = Notifikasi::create([
                'user_id' => $user->id,
                'tipe' => $tipe,
                'judul' => $judul,
                'isi' => $isi,
                'data' => $data,
            ]);
        }

        if ($this->enabled($user, 'email', $tipe) && $user->email !== '') {
            Mail::to($user->email)->queue(new NotificationMail($judul, $isi));
        }

        if ($this->enabled($user, 'whatsapp', $tipe) && ! empty($user->no_whatsapp)) {
            try {
                $this->whatsapp->default()->send((string) $user->no_whatsapp, $judul.': '.$isi);
            } catch (\Throwable $exception) {
                logger()->warning('Gagal mengirim WhatsApp', [
                    'user_id' => $user->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $notifikasi;
    }

    public function enabled(User $user, string $channel, string $type): bool
    {
        $value = PreferensiNotifikasi::query()
            ->where('user_id', $user->id)
            ->where('kanal', $channel)
            ->where('tipe', $type)
            ->value('aktif');

        return $value === null ? true : (bool) $value;
    }

    public function setPreference(User $user, string $channel, string $type, bool $active): PreferensiNotifikasi
    {
        return PreferensiNotifikasi::query()->updateOrCreate(
            ['user_id' => $user->id, 'kanal' => $channel, 'tipe' => $type],
            ['aktif' => $active],
        );
    }
}
