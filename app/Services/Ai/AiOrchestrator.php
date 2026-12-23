<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiConversationStatus;
use App\Enums\AiGuardrailFlag;
use App\Enums\AiIntent;
use App\Enums\AiRole;
use App\Exceptions\BusinessException;
use App\Models\AiConversation;
use App\Models\AiIncident;
use App\Models\AiKnowledgeArticle;
use App\Models\AiMessage;
use App\Models\AiPromptVersion;
use App\Models\AiTopicBlock;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Llm\LlmManager;
use App\Support\Settings;
use App\Support\Time;
use Illuminate\Support\Facades\DB;

/**
 * Orkestrator Asisten KampusJasa: kuota, penyamaran PII, klasifikasi maksud,
 * RAG artikel terbit, pemisahan instruksi sistem, guardrail, metadata
 * ketertelusuran, dan penawaran eskalasi (Modul N, NFR-28..NFR-36).
 */
final class AiOrchestrator
{
    public function __construct(
        private readonly PiiMasker $masker,
        private readonly IntentClassifier $classifier,
        private readonly ArticleRetriever $retriever,
        private readonly PromptBuilder $prompts,
        private readonly GuardrailService $guardrail,
        private readonly LlmManager $llm,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{pesan: string, conversation_id?: string|null, pesanan_id?: string|null, kanal?: string|null, scenario?: string|null}  $data
     * @return array<string, mixed>
     */
    public function chat(User $user, array $data): array
    {
        $text = trim((string) $data['pesan']);

        if ($text === '' || mb_strlen($text) > 2000) {
            throw new BusinessException('Pesan tidak valid (1-2000 karakter).', 'AI_MESSAGE_INVALID', 422);
        }

        $this->assertGlobalBudget();

        $conversation = $this->resolveConversation($user, $data);
        $pesanan = $this->resolveOrderContext($user, $conversation, $data['pesanan_id'] ?? null);

        $masked = $this->masker->mask($text);
        $maskedText = $masked['masked'];

        $classification = $this->classifier->classify($maskedText);
        $intent = $classification['intent'];

        $blockedTopic = $this->blockedTopic($maskedText);

        if ($blockedTopic !== null) {
            return $this->respondWithoutModel(
                $user,
                $conversation,
                $intent,
                $maskedText,
                'Topik ini sedang dialihkan langsung ke admin. Saya dapat membuatkan tiket eskalasi agar Anda dibantu admin.',
                AiGuardrailFlag::TopikDiblokir,
                0.0,
                true,
            );
        }

        if ($classification['out_of_scope']) {
            return $this->respondWithoutModel(
                $user,
                $conversation,
                $intent,
                $maskedText,
                'Maaf, saya hanya membantu pertanyaan seputar penggunaan platform KampusJasa (pemesanan, pembayaran, pembatalan, pengembalian dana, verifikasi, S&K, dan akun). Saya dapat menghubungkan Anda ke admin bila perlu.',
                AiGuardrailFlag::LuarLingkup,
                0.0,
                true,
            );
        }

        $articles = $this->retriever->retrieve($maskedText, $intent->value, (int) config('kampusjasa.ai.retrieval_limit', 3));
        $confidence = $this->retriever->bestScore($articles);

        $promptVersion = $conversation->prompt_version_id === null
            ? AiPromptVersion::aktif()
            : AiPromptVersion::query()->find($conversation->prompt_version_id);

        $history = $this->history($conversation);
        $orderContext = $pesanan === null ? '' : $this->orderContext($pesanan);

        $articlePayload = $articles->map(fn (AiKnowledgeArticle $article): array => [
            'id' => $article->public_id,
            'judul' => $article->judul,
            'ringkasan' => mb_substr(strip_tags($article->isi_markdown), 0, 400),
            'skor' => round((float) $article->getAttribute('skor'), 3),
        ])->all();

        $messages = $this->prompts->build(
            $promptVersion,
            $articlePayload,
            $orderContext,
            $history,
            $maskedText,
        );

        $this->assertConversationBudget($conversation);

        $started = microtime(true);
        $flag = null;
        $offerEscalation = false;

        try {
            $response = $this->llm->default()->generate($messages, [
                'scenario' => $data['scenario'] ?? null,
                'model' => (string) (config('services.llm.model') ?: 'fake-llm-v1'),
                'articles' => $articlePayload,
                'order' => $orderContext,
            ]);

            $answer = $response->text;
            $tokensIn = $response->tokensIn;
            $tokensOut = $response->tokensOut;
            $model = $response->model;
            $latency = $response->latencyMs;
        } catch (\Throwable $exception) {
            AiIncident::create([
                'tipe' => 'llm_failure',
                'pesan' => mb_substr($exception->getMessage(), 0, 500),
                'conversation_id' => $conversation->id,
            ]);

            $answer = 'Maaf, layanan asisten sedang mengalami gangguan. Anda dapat mencoba lagi atau menghubungi admin agar dibantu langsung.';
            $tokensIn = 0;
            $tokensOut = 0;
            $model = 'unavailable';
            $latency = (int) round((microtime(true) - $started) * 1000);
            $flag = AiGuardrailFlag::KegagalanLayanan->value;
            $offerEscalation = true;
        }

        if ($flag === null) {
            $check = $this->guardrail->evaluate($answer, $intent, $maskedText);

            if (! $check['passed']) {
                $answer = $check['answer'];
                $flag = $check['flag'];
                $offerEscalation = true;
            }
        }

        if ($confidence < (float) config('kampusjasa.ai.low_confidence_threshold', 0.45) && $flag === null) {
            $flag = AiGuardrailFlag::KeyakinanRendah->value;
            $offerEscalation = true;
        }

        $cost = $this->cost($tokensIn, $tokensOut);

        [$userMessage, $assistantMessage] = DB::transaction(function () use (
            $conversation,
            $maskedText,
            $intent,
            $answer,
            $articlePayload,
            $confidence,
            $flag,
            $tokensIn,
            $tokensOut,
            $cost,
            $latency,
            $model,
        ): array {
            $conversation->forceFill([
                'terakhir_pada' => now(),
                'status' => AiConversationStatus::Aktif,
                'prompt_version_id' => $conversation->prompt_version_id ?? AiPromptVersion::aktif()?->id,
            ])->save();

            $userMessage = AiMessage::create([
                'conversation_id' => $conversation->id,
                'peran' => AiRole::User,
                'isi' => $maskedText,
                'intent' => $intent->value,
                'token_masuk' => 0,
                'token_keluar' => 0,
                'biaya_idr' => 0,
                'dibuat_pada' => now(),
            ]);

            $assistantMessage = AiMessage::create([
                'conversation_id' => $conversation->id,
                'peran' => AiRole::Assistant,
                'isi' => $answer,
                'intent' => $intent->value,
                'artikel_rujukan' => $articlePayload,
                'skor_keyakinan' => round($confidence, 3),
                'guardrail_flag' => $flag,
                'model' => $model,
                'token_masuk' => $tokensIn,
                'token_keluar' => $tokensOut,
                'biaya_idr' => $cost,
                'latency_ms' => $latency,
                'dibuat_pada' => now(),
            ]);

            return [$userMessage, $assistantMessage];
        });

        $this->audit->log('ai.chat', 'ai_message', $assistantMessage->id, null, [
            'intent' => $intent->value,
            'guardrail' => $flag,
            'confidence' => $confidence,
        ], $user);

        return [
            'conversation_id' => $conversation->public_id,
            'pesan' => [
                'id' => $assistantMessage->public_id,
                'jawaban' => $assistantMessage->isi,
                'rujukan' => $articlePayload,
                'skor_keyakinan' => $assistantMessage->skor_keyakinan,
                'guardrail_flag' => $flag,
                'ditawarkan_eskalasi' => $offerEscalation,
                'latency_ms' => $latency,
                'token_masuk' => $tokensIn,
                'token_keluar' => $tokensOut,
            ],
            'pengungkapan' => 'Anda berinteraksi dengan asisten AI KampusJasa, bukan admin. Jawaban bersifat informatif.',
            'tombol_hubungi_admin' => true,
        ];
    }

    /**
     * @param  array{conversation_id?: string|null, pesanan_id?: string|null, kanal?: string|null, pesan: string}  $data
     */
    private function resolveConversation(User $user, array $data): AiConversation
    {
        if (! empty($data['conversation_id'])) {
            $conversation = AiConversation::query()->where('public_id', (string) $data['conversation_id'])->first();

            if ($conversation === null || $conversation->user_id !== $user->id) {
                throw BusinessException::notFound('Percakapan tidak ditemukan.');
            }

            if (in_array($conversation->status, [AiConversationStatus::Ditutup, AiConversationStatus::Dieskalasi], true)) {
                throw new BusinessException('Percakapan sudah ditutup atau dieskalasi ke admin.', 'AI_CONVERSATION_CLOSED', 422);
            }

            return $conversation;
        }

        $quota = (int) Settings::get('ai.daily_conversation_quota', 20);
        $start = now()->startOfDay();
        $end = now()->endOfDay();

        return DB::transaction(function () use ($user, $data, $quota, $start, $end): AiConversation {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $used = AiConversation::query()
                ->where('user_id', $user->id)
                ->whereBetween('mulai_pada', [$start, $end])
                ->count();

            if ($used >= $quota) {
                throw new BusinessException(
                    'Kuota percakapan asisten untuk hari ini sudah habis. Silakan hubungi admin melalui formulir bantuan.',
                    'AI_QUOTA_EXCEEDED',
                    429,
                );
            }

            return AiConversation::create([
                'user_id' => $user->id,
                'kanal' => (string) ($data['kanal'] ?? 'web'),
                'status' => AiConversationStatus::Aktif,
                'prompt_version_id' => AiPromptVersion::aktif()?->id,
                'mulai_pada' => now(),
                'terakhir_pada' => now(),
            ]);
        });
    }

    private function assertConversationBudget(AiConversation $conversation): void
    {
        $maxConversationCost = (int) Settings::get('ai.max_conversation_cost_idr', 150);

        if ($maxConversationCost <= 0) {
            return;
        }

        $conversationCost = (int) AiMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('peran', AiRole::Assistant)
            ->sum('biaya_idr');

        if ($conversationCost >= $maxConversationCost) {
            throw new BusinessException(
                'Batas biaya percakapan asisten telah tercapai. Silakan buat percakapan baru atau hubungi admin.',
                'AI_CONVERSATION_COST_EXCEEDED',
                429,
            );
        }
    }

    private function assertGlobalBudget(): void
    {
        $dailyTokenBudget = (int) Settings::get('ai.daily_token_budget', 2000000);

        if ($dailyTokenBudget > 0) {
            $start = now()->startOfDay();
            $end = now()->endOfDay();
            $tokensIn = (int) AiMessage::query()
                ->whereBetween('dibuat_pada', [$start, $end])
                ->sum('token_masuk');
            $tokensOut = (int) AiMessage::query()
                ->whereBetween('dibuat_pada', [$start, $end])
                ->sum('token_keluar');

            if ($tokensIn + $tokensOut >= $dailyTokenBudget) {
                throw new BusinessException(
                    'Anggaran token harian asisten telah tercapai. Silakan coba lagi besok.',
                    'AI_DAILY_TOKEN_BUDGET_EXCEEDED',
                    429,
                );
            }
        }

        $monthlyBudget = (int) Settings::get('ai.monthly_budget_idr', 500000);

        if ($monthlyBudget <= 0) {
            return;
        }

        $spent = (int) AiMessage::query()
            ->whereBetween('dibuat_pada', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('biaya_idr');

        if ($spent >= $monthlyBudget) {
            throw new BusinessException(
                'Anggaran biaya bulanan asisten telah tercapai. Silakan hubungi admin.',
                'AI_MONTHLY_BUDGET_EXCEEDED',
                429,
            );
        }
    }

    private function resolveOrderContext(User $user, AiConversation $conversation, ?string $requestedOrder): ?Pesanan
    {
        $publicId = $requestedOrder;

        if ($publicId === null && $conversation->pesanan_id !== null) {
            return Pesanan::query()->find($conversation->pesanan_id);
        }

        if ($publicId === null) {
            return null;
        }

        $pesanan = Pesanan::query()->where('public_id', $publicId)->first();

        if ($pesanan === null) {
            throw BusinessException::notFound('Pesanan tidak ditemukan.');
        }

        if (! $pesanan->isParticipant($user->id)) {
            throw BusinessException::forbidden('Anda tidak berhak memakai konteks pesanan ini.');
        }

        $conversation->forceFill(['pesanan_id' => $pesanan->id])->save();

        return $pesanan;
    }

    private function blockedTopic(string $text): ?AiTopicBlock
    {
        $lower = mb_strtolower($text);

        return AiTopicBlock::query()
            ->where('aktif', true)
            ->get()
            ->first(fn (AiTopicBlock $block): bool => $block->topik !== '' && str_contains($lower, mb_strtolower($block->topik)));
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    private function history(AiConversation $conversation): array
    {
        $limit = max(1, Settings::int('ai.context_messages', 20));

        return AiMessage::query()
            ->where('conversation_id', $conversation->id)
            ->latest('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->map(fn (AiMessage $message): array => [
                'role' => $message->peran === AiRole::Assistant ? 'assistant' : 'user',
                'content' => $message->isi,
            ])
            ->values()
            ->all();
    }

    private function orderContext(Pesanan $pesanan): string
    {
        return trim(sprintf(
            'Kode: %s | Status: %s | Jadwal: %s | Total: Rp%d',
            $pesanan->kode,
            $pesanan->status->label(),
            Time::toApi($pesanan->jadwal_mulai),
            $pesanan->total,
        ));
    }

    private function cost(int $tokensIn, int $tokensOut): int
    {
        $in = ($tokensIn / 1000) * (float) config('kampusjasa.ai.cost_per_1k_input_tokens_idr', 3);
        $out = ($tokensOut / 1000) * (float) config('kampusjasa.ai.cost_per_1k_output_tokens_idr', 9);

        return (int) ceil($in + $out);
    }

    /**
     * @return array<string, mixed>
     */
    private function respondWithoutModel(
        User $user,
        AiConversation $conversation,
        AiIntent $intent,
        string $maskedText,
        string $answer,
        AiGuardrailFlag $flag,
        float $confidence,
        bool $offerEscalation,
    ): array {
        $userMessage = AiMessage::create([
            'conversation_id' => $conversation->id,
            'peran' => AiRole::User,
            'isi' => $maskedText,
            'intent' => $intent->value,
            'dibuat_pada' => now(),
        ]);

        $assistantMessage = AiMessage::create([
            'conversation_id' => $conversation->id,
            'peran' => AiRole::Assistant,
            'isi' => $answer,
            'intent' => $intent->value,
            'artikel_rujukan' => [],
            'skor_keyakinan' => $confidence,
            'guardrail_flag' => $flag->value,
            'dibuat_pada' => now(),
        ]);

        $conversation->forceFill(['terakhir_pada' => now()])->save();

        $this->audit->log('ai.chat', 'ai_message', $assistantMessage->id, null, [
            'flag' => $flag->value,
            'konversasi' => $conversation->id,
        ], $user);

        return [
            'conversation_id' => $conversation->public_id,
            'pesan' => [
                'id' => $assistantMessage->public_id,
                'jawaban' => $answer,
                'rujukan' => [],
                'skor_keyakinan' => $confidence,
                'guardrail_flag' => $flag->value,
                'ditawarkan_eskalasi' => $offerEscalation,
                'latency_ms' => 0,
                'token_masuk' => 0,
                'token_keluar' => 0,
            ],
            'pengungkapan' => 'Anda berinteraksi dengan asisten AI KampusJasa, bukan admin. Jawaban bersifat informatif.',
            'tombol_hubungi_admin' => true,
        ];
    }
}
