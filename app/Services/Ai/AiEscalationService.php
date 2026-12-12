<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiConversationStatus;
use App\Enums\AiFeedbackValue;
use App\Enums\AiUrgency;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessException;
use App\Models\AiConversation;
use App\Models\AiEscalation;
use App\Models\AiFeedback;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Eskalasi ke admin dengan ringkasan + transkrip dan umpan balik jawaban
 * (FR-N08..N11).
 */
final class AiEscalationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function escalate(
        User $user,
        string $conversationPublicId,
        string $kategori,
        ?string $catatan = null,
    ): AiEscalation {
        $conversation = AiConversation::query()->where('public_id', $conversationPublicId)->first();

        if ($conversation === null || $conversation->user_id !== $user->id) {
            throw BusinessException::notFound('Percakapan tidak ditemukan.');
        }

        $existing = $conversation->escalation;

        if ($existing !== null) {
            return $existing;
        }

        $messages = AiMessage::query()
            ->where('conversation_id', $conversation->id)
            ->latest('id')
            ->limit(8)
            ->get()
            ->reverse();

        $transcript = $messages->map(fn (AiMessage $message): string => sprintf(
            '%s: %s',
            $message->peran->value === 'user' ? 'Pengguna' : 'Asisten',
            mb_substr($message->isi, 0, 240),
        ))->implode("\n");

        $orderCode = $conversation->pesanan?->kode;

        $ringkasan = trim(sprintf(
            "%s\n\nTranskrip terakhir:\n%s",
            $catatan ?? 'Pengguna meminta bantuan admin.',
            $transcript,
        ));

        $urgency = $this->urgencyFor($kategori, $catatan);

        return DB::transaction(function () use ($conversation, $user, $kategori, $ringkasan, $urgency, $orderCode): AiEscalation {
            $escalation = AiEscalation::create([
                'conversation_id' => $conversation->id,
                'kategori_masalah' => $kategori,
                'ringkasan' => mb_substr($ringkasan.($orderCode !== null ? "\nPesanan: ".$orderCode : ''), 0, 2000),
                'urgensi' => $urgency,
                'status' => TicketStatus::Baru,
            ]);

            $conversation->forceFill([
                'status' => AiConversationStatus::Dieskalasi,
                'terakhir_pada' => now(),
            ])->save();

            $this->audit->log('ai.escalate', 'ai_escalation', $escalation->id, null, [
                'kategori' => $kategori,
                'urgensi' => $urgency->value,
            ], $user);

            return $escalation;
        });
    }

    public function feedback(
        User $user,
        string $messagePublicId,
        AiFeedbackValue $value,
        ?string $komentar,
    ): AiFeedback {
        $message = AiMessage::query()->where('public_id', $messagePublicId)->first();

        if ($message === null) {
            throw BusinessException::notFound('Pesan tidak ditemukan.');
        }

        $conversation = $message->conversation;

        if ($conversation->user_id !== $user->id) {
            throw BusinessException::forbidden('Pesan bukan milik percakapan Anda.');
        }

        if ($message->peran->value !== 'assistant') {
            throw new BusinessException('Umpan balik hanya untuk jawaban asisten.', 'AI_FEEDBACK_INVALID', 422);
        }

        return AiFeedback::query()->updateOrCreate(
            ['message_id' => $message->id, 'penilai_id' => $user->id],
            ['nilai' => $value, 'komentar' => $komentar],
        );
    }

    private function urgencyFor(string $kategori, ?string $catatan): AiUrgency
    {
        $lower = mb_strtolower(($catatan ?? '').' '.$kategori);

        if (str_contains($lower, 'refund') || str_contains($lower, 'dana') || str_contains($lower, 'sengketa')) {
            return AiUrgency::Tinggi;
        }

        return AiUrgency::Sedang;
    }
}
