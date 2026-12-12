<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AiArticleRequest;
use App\Http\Requests\Admin\AiEscalationStatusRequest;
use App\Http\Requests\Admin\AiTopicRequest;
use App\Http\Resources\AiArticleResource;
use App\Http\Resources\AiEscalationResource;
use App\Http\Resources\AiMessageResource;
use App\Http\Resources\AiTopicResource;
use App\Models\AiConversation;
use App\Models\AiEscalation;
use App\Models\AiKnowledgeArticle;
use App\Models\AiMessage;
use App\Models\AiTopicBlock;
use App\Models\User;
use App\Services\Ai\AiKnowledgeService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AiController extends Controller
{
    public function __construct(private readonly AiKnowledgeService $knowledge) {}

    public function articles(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['draf', 'terbit', 'arsip'])],
        ]);

        $query = AiKnowledgeArticle::query()->orderByDesc('id');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $items = $query->get();

        return ApiResponse::success(AiArticleResource::collection($items)->resolve(), 'Daftar artikel knowledge base.');
    }

    public function storeArticle(AiArticleRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $article = $this->knowledge->create($admin, [
            'judul' => (string) $request->string('judul'),
            'kategori' => (string) $request->string('kategori'),
            'isi_markdown' => (string) $request->string('isi_markdown'),
        ]);

        return ApiResponse::created((new AiArticleResource($article))->resolve(), 'Artikel dibuat sebagai draf.');
    }

    public function updateArticle(AiArticleRequest $request, AiKnowledgeArticle $article): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $article = $this->knowledge->update($article, $admin, [
            'judul' => (string) $request->string('judul'),
            'kategori' => (string) $request->string('kategori'),
            'isi_markdown' => (string) $request->string('isi_markdown'),
        ]);

        return ApiResponse::success((new AiArticleResource($article))->resolve(), 'Artikel diperbarui dan menjadi draf untuk ditinjau.');
    }

    public function publishArticle(Request $request, AiKnowledgeArticle $article): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $article = $this->knowledge->publish($article, $admin);

        return ApiResponse::success((new AiArticleResource($article))->resolve(), 'Artikel terbit setelah ditinjau admin.');
    }

    public function review(Request $request): JsonResponse
    {
        $request->validate([
            'guardrail' => ['nullable', 'boolean'],
            'keyakinan_rendah' => ['nullable', 'boolean'],
            'eskalasi' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $threshold = (float) config('kampusjasa.ai.low_confidence_threshold', 0.45);

        $query = AiMessage::query()
            ->with(['conversation.user', 'conversation.pesanan'])
            ->where('peran', 'assistant')
            ->orderByDesc('id');

        if ($request->boolean('guardrail')) {
            $query->whereNotNull('guardrail_flag');
        }

        if ($request->boolean('keyakinan_rendah')) {
            $query->where('skor_keyakinan', '<', $threshold);
        }

        if ($request->boolean('eskalasi')) {
            $query->whereHas('conversation', fn ($conversation) => $conversation->where('status', 'DIESKALASI'));
        }

        $paginator = $query->paginate((int) $request->integer('per_page', 20));

        return ApiResponse::paginatedCollection($paginator, AiMessageResource::class, 'Antrean tinjauan jawaban AI.');
    }

    public function flagMessage(Request $request, AiMessage $message): JsonResponse
    {
        $request->validate(['salah' => ['nullable', 'boolean']]);

        $message->forceFill(['ditandai_salah' => $request->boolean('salah', true)])->save();

        return ApiResponse::success((new AiMessageResource($message))->resolve(), 'Jawaban ditandai.');
    }

    public function topics(): JsonResponse
    {
        $items = AiTopicBlock::query()->orderBy('topik')->get();

        return ApiResponse::success(AiTopicResource::collection($items)->resolve(), 'Daftar topik terblokir.');
    }

    public function setTopic(AiTopicRequest $request): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $topic = $this->knowledge->setTopic(
            $admin,
            (string) $request->string('topik'),
            (bool) $request->boolean('aktif'),
            $request->input('alasan'),
        );

        return ApiResponse::success((new AiTopicResource($topic))->resolve(), 'Topik diperbarui.');
    }

    public function escalations(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['BARU', 'DIPROSES', 'MENUNGGU_PENGGUNA', 'SELESAI'])],
        ]);

        $query = AiEscalation::query()
            ->with('conversation')
            ->orderBy('status')
            ->orderByDesc('id');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $paginator = $query->paginate((int) $request->integer('per_page', 20));

        return ApiResponse::paginatedCollection($paginator, AiEscalationResource::class, 'Antrean eskalasi AI.');
    }

    public function updateEscalation(AiEscalationStatusRequest $request, AiEscalation $escalation): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $status = TicketStatus::from((string) $request->string('status'));

        $escalation->forceFill([
            'status' => $status,
            'ditangani_oleh' => $admin->id,
            'ditutup_pada' => $status === TicketStatus::Selesai ? now() : $escalation->ditutup_pada,
        ])->save();

        return ApiResponse::success((new AiEscalationResource($escalation->load('conversation')))->resolve(), 'Status eskalasi diperbarui.');
    }

    public function showEscalation(AiEscalation $escalation): JsonResponse
    {
        $escalation->load(['conversation.messages', 'conversation.user', 'conversation.pesanan']);

        $payload = (new AiEscalationResource($escalation))->resolve();
        $payload['transkrip'] = AiMessageResource::collection($escalation->conversation->messages)->resolve();

        return ApiResponse::success($payload, 'Detail tiket eskalasi beserta transkrip.');
    }

    public function metrics(Request $request): JsonResponse
    {
        $start = now()->startOfDay();
        $end = now()->endOfDay();

        $sessions = AiConversation::query()->whereBetween('mulai_pada', [$start, $end])->count();
        $escalated = AiEscalation::query()->whereBetween('created_at', [$start, $end])->count();

        $assistantMessages = AiMessage::query()
            ->where('peran', 'assistant')
            ->whereBetween('dibuat_pada', [$start, $end]);

        $latency = (int) round((float) (clone $assistantMessages)->avg('latency_ms'));
        $tokens = (int) (clone $assistantMessages)->sum('token_masuk') + (int) (clone $assistantMessages)->sum('token_keluar');
        $cost = (int) (clone $assistantMessages)->sum('biaya_idr');
        $flagged = AiMessage::query()->where('ditandai_salah', true)->count();
        $guardrail = AiMessage::query()->whereNotNull('guardrail_flag')->whereBetween('dibuat_pada', [$start, $end])->count();

        return ApiResponse::success([
            'sesi_hari_ini' => $sessions,
            'eskalasi_hari_ini' => $escalated,
            'tingkat_penyelesaian_tanpa_eskalasi' => $sessions === 0 ? 1.0 : round(max(0, $sessions - $escalated) / $sessions, 3),
            'rata_rata_latency_ms' => $latency,
            'total_token' => $tokens,
            'total_biaya_idr' => $cost,
            'jawaban_ditandai_salah' => $flagged,
            'guardrail_hari_ini' => $guardrail,
            'percakapan_terbuka' => AiConversation::query()->where('status', 'AKTIF')->count(),
        ], 'Metrik percakapan AI.');
    }
}
