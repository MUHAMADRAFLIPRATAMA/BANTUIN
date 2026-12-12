<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\AiFeedbackValue;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\AiChatRequest;
use App\Http\Requests\Ai\AiEscalateRequest;
use App\Http\Requests\Ai\AiFeedbackRequest;
use App\Http\Resources\AiConversationResource;
use App\Http\Resources\AiEscalationResource;
use App\Models\AiConversation;
use App\Models\User;
use App\Services\Ai\AiEscalationService;
use App\Services\Ai\AiOrchestrator;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiChatController extends Controller
{
    public function __construct(
        private readonly AiOrchestrator $orchestrator,
        private readonly AiEscalationService $escalations,
    ) {}

    public function chat(AiChatRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $result = $this->orchestrator->chat($user, [
            'pesan' => (string) $request->string('pesan'),
            'conversation_id' => $request->input('conversation_id'),
            'pesanan_id' => $request->input('pesanan_id'),
            'kanal' => $request->input('kanal'),
            'scenario' => $request->input('scenario'),
        ]);

        return ApiResponse::success($result, 'Jawaban asisten.');
    }

    public function escalate(AiEscalateRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $escalation = $this->escalations->escalate(
            $user,
            (string) $request->string('conversation_id'),
            (string) $request->string('kategori'),
            $request->input('catatan'),
        );

        return ApiResponse::created(
            (new AiEscalationResource($escalation))->resolve(),
            'Tiket eskalasi dibuat. Admin akan menindaklanjuti.',
        );
    }

    public function feedback(AiFeedbackRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $feedback = $this->escalations->feedback(
            $user,
            (string) $request->string('message_id'),
            AiFeedbackValue::from((string) $request->string('nilai')),
            $request->input('komentar'),
        );

        return ApiResponse::success(['id' => $feedback->public_id], 'Umpan balik tersimpan.');
    }

    public function conversations(Request $request): JsonResponse
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $query = AiConversation::query()
            ->with(['pesanan', 'escalation'])
            ->where('user_id', $user->id)
            ->orderByDesc('id');

        if ($request->filled('dari')) {
            $query->where('mulai_pada', '>=', $request->input('dari'));
        }

        if ($request->filled('sampai')) {
            $query->where('mulai_pada', '<=', $request->input('sampai'));
        }

        $paginator = $query->paginate((int) $request->integer('per_page', 20));

        return ApiResponse::paginatedCollection($paginator, AiConversationResource::class, 'Riwayat percakapan AI.');
    }

    public function show(Request $request, AiConversation $aiConversation): JsonResponse
    {
        if ($aiConversation->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return ApiResponse::error('Percakapan tidak ditemukan.', 404, 'NOT_FOUND');
        }

        $aiConversation->load(['messages', 'pesanan', 'escalation']);

        return ApiResponse::success(
            (new AiConversationResource($aiConversation))->resolve(),
            'Detail percakapan AI.',
        );
    }
}
