<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\StoreMessageRequest;
use App\Http\Resources\PesanResource;
use App\Models\Pesanan;
use App\Models\User;
use App\Services\Chat\ChatService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function __construct(private readonly ChatService $chat) {}

    public function report(Request $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('view', $pesanan);

        $validated = $request->validate([
            'kategori' => ['required', 'string', 'max:60'],
            'uraian' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $pelanggaran = $this->chat->report(
            $pesanan,
            $user,
            (string) $validated['kategori'],
            (string) $validated['uraian'],
        );

        return ApiResponse::created(
            ['id' => $pelanggaran->public_id, 'status' => $pelanggaran->status],
            'Laporan diteruskan ke antrean admin.',
        );
    }

    public function conversation(Request $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('view', $pesanan);

        /** @var User $user */
        $user = $request->user();

        $conversation = $this->chat->conversationFor($pesanan);

        return ApiResponse::success([
            'id' => $conversation->public_id,
            'status' => $conversation->status->value,
            'belum_dibaca' => $this->chat->unreadCount($pesanan, $user),
        ], 'Status percakapan pesanan.');
    }

    public function messages(Request $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('view', $pesanan);

        $validated = $request->validate([
            'after_id' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $afterId = $request->integer('after_id') ?: null;
        $limit = (int) ($validated['limit'] ?? 100);

        $items = $this->chat->messages($pesanan, $user, $afterId, $limit + 1);
        $hasMore = $items->count() > $limit;
        $items = $items->take($limit)->values()->load('pengirim');

        return ApiResponse::success(
            PesanResource::collection($items)->resolve(),
            'Pesan percakapan.',
            200,
            [
                'has_more' => $hasMore,
                'next_after_id' => $items->last()?->id,
            ],
        );
    }

    public function store(StoreMessageRequest $request, Pesanan $pesanan): JsonResponse
    {
        $this->authorize('act', $pesanan);

        /** @var User $user */
        $user = $request->user();

        $result = $this->chat->send(
            $pesanan,
            $user,
            $request->input('isi'),
            $request->file('lampiran'),
        );

        $result['pesan']->load('pengirim');

        return ApiResponse::created([
            'pesan' => (new PesanResource($result['pesan']))->resolve(),
            'peringatan' => $result['peringatan'],
        ], $result['peringatan'] === null
            ? 'Pesan terkirim.'
            : 'Pesan terkirim, tetapi terdeteksi memuat kontak/ajakan transaksi di luar platform.');
    }
}
