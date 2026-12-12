<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Models\Pelanggaran;
use App\Models\Pesan;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat pelanggaran transaksi luar platform dari percakapan (FR-M09).
 */
final class ViolationService
{
    public function __construct(
        private readonly ViolationDetector $detector,
        private readonly NotificationService $notifications,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return array{jenis: string, tingkat: string, bukti: string}|null
     */
    public function inspectMessage(Pesan $pesan): ?array
    {
        $match = $this->detector->detect((string) $pesan->isi);

        if ($match === null) {
            return null;
        }

        DB::transaction(function () use ($pesan, $match): void {
            $pesan->forceFill(['ditandai_pelanggaran' => true])->save();

            $pelanggaran = Pelanggaran::create([
                'user_id' => $pesan->pengirim_id,
                'jenis' => $match['jenis'],
                'tingkat' => $match['tingkat'],
                'bukti' => $match['bukti'],
                'sumber' => 'chat',
                'status' => 'tercatat',
                'pesan_id' => $pesan->id,
            ]);

            $sender = User::query()->find($pesan->pengirim_id);

            if ($sender !== null) {
                $this->notifications->notify(
                    $sender,
                    'pelanggaran',
                    'Peringatan Transaksi di Luar Platform',
                    'Pesan Anda terdeteksi memuat kontak atau ajakan transaksi di luar platform. Transaksi di luar platform tidak dilindungi escrow dan dapat dikenai sanksi.',
                    ['pelanggaran_id' => $pelanggaran->public_id],
                );
            }

            $this->audit->log('pelanggaran.tercatat', 'pelanggaran', $pelanggaran->id, null, [
                'jenis' => $match['jenis'],
                'tingkat' => $match['tingkat'],
            ]);
        });

        return $match;
    }
}
