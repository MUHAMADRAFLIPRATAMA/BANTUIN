<?php

declare(strict_types=1);

namespace App\Services\Chat;

use App\Enums\ConversationStatus;
use App\Exceptions\BusinessException;
use App\Models\Pelanggaran;
use App\Models\Percakapan;
use App\Models\Pesan;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FileStorageService;
use App\Services\NotificationService;
use App\Support\TextSanitizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Percakapan per pesanan: hanya aktif setelah pesanan dibuat, mendukung
 * gambar 5 MB, penandaan baca, dan deteksi pelanggaran (FR-H01..H03, FR-H09).
 */
final class ChatService
{
    public function __construct(
        private readonly FileStorageService $files,
        private readonly ViolationService $violations,
        private readonly NotificationService $notifications,
        private readonly AuditLogger $audit,
    ) {}

    public function conversationFor(Pesanan $pesanan): Percakapan
    {
        return Percakapan::query()->firstOrCreate(
            ['pesanan_id' => $pesanan->id],
            ['status' => ConversationStatus::Aktif],
        );
    }

    /**
     * @return array{pesan: Pesan, peringatan: array{jenis: string, tingkat: string, bukti: string}|null}
     */
    public function send(Pesanan $pesanan, User $user, ?string $isi, ?UploadedFile $lampiran = null): array
    {
        $this->assertParticipant($pesanan, $user);

        $conversation = $this->conversationFor($pesanan);

        if ($conversation->status !== ConversationStatus::Aktif) {
            throw new BusinessException('Percakapan sudah ditutup dan hanya dapat dibaca.', 'CONVERSATION_CLOSED', 422);
        }

        $text = TextSanitizer::clean($isi, 5000);

        if (($text === null || $text === '') && $lampiran === null) {
            throw new BusinessException('Pesan atau lampiran wajib diisi.', 'MESSAGE_EMPTY', 422);
        }

        $path = null;

        if ($lampiran !== null) {
            $path = $this->files->storeImage(
                $lampiran,
                'chat/'.$conversation->public_id,
                (int) config('kampusjasa.uploads.chat_image_max_kb', 5120),
            );
        }

        $pesan = DB::transaction(function () use ($conversation, $user, $text, $path): Pesan {
            $pesan = Pesan::create([
                'percakapan_id' => $conversation->id,
                'pengirim_id' => $user->id,
                'isi' => $text,
                'lampiran_path' => $path,
            ]);

            $recipient = $conversation->pesanan->user_id === $user->id
                ? $conversation->pesanan->penyedia
                : $conversation->pesanan->user;

            $this->notifications->notify(
                $recipient,
                'pesan',
                'Pesan Baru pada Pesanan '.$conversation->pesanan->kode,
                mb_substr($text !== null && $text !== '' ? $text : '[gambar]', 0, 140),
                ['pesanan_id' => $conversation->pesanan->public_id],
            );

            return $pesan;
        });

        $warning = $this->violations->inspectMessage($pesan);

        $this->audit->log('pesan.kirim', 'pesan', $pesan->id, null, ['percakapan_id' => $conversation->id], $user);

        return ['pesan' => $pesan, 'peringatan' => $warning];
    }

    /**
     * @return Collection<int, Pesan>
     */
    public function messages(Pesanan $pesanan, User $user, ?int $afterId = null, int $limit = 100): Collection
    {
        $this->assertParticipant($pesanan, $user);

        $conversation = $this->conversationFor($pesanan);

        Pesan::query()
            ->where('percakapan_id', $conversation->id)
            ->where('pengirim_id', '!=', $user->id)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return Pesan::query()
            ->where('percakapan_id', $conversation->id)
            ->when($afterId !== null, fn ($query) => $query->where('id', '>', $afterId))
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function report(Pesanan $pesanan, User $user, string $kategori, string $uraian): Pelanggaran
    {
        $this->assertParticipant($pesanan, $user);

        $other = $pesanan->user_id === $user->id ? $pesanan->penyedia : $pesanan->user;

        $pelanggaran = Pelanggaran::create([
            'user_id' => $other->id,
            'jenis' => $kategori,
            'tingkat' => 'sedang',
            'bukti' => 'Laporan percakapan oleh '.$user->nama.': '.$uraian,
            'sumber' => 'laporan',
            'status' => 'menunggu',
        ]);

        $this->audit->log('percakapan.lapor', 'pelanggaran', $pelanggaran->id, null, [
            'pesanan_id' => $pesanan->id,
            'kategori' => $kategori,
        ], $user);

        return $pelanggaran;
    }

    public function unreadCount(Pesanan $pesanan, User $user): int
    {
        $conversation = $this->conversationFor($pesanan);

        return Pesan::query()
            ->where('percakapan_id', $conversation->id)
            ->where('pengirim_id', '!=', $user->id)
            ->whereNull('dibaca_pada')
            ->count();
    }

    private function assertParticipant(Pesanan $pesanan, User $user): void
    {
        if (! $pesanan->isParticipant($user->id)) {
            throw BusinessException::forbidden('Anda bukan peserta pesanan ini.');
        }
    }
}
