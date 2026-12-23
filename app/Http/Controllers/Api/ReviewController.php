<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\ReplyReviewRequest;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Requests\Review\UpdateReviewRequest;
use App\Http\Resources\UlasanResource;
use App\Models\Jasa;
use App\Models\Pesanan;
use App\Models\Ulasan;
use App\Models\User;
use App\Services\ReviewService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function store(StoreReviewRequest $request, Pesanan $pesanan): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $ulasan = $this->reviews->create($pesanan, $user, [
            'rating' => (int) $request->input('rating'),
            'komentar' => $request->input('komentar'),
            'tags' => $request->input('tags'),
        ], $request->file('foto'));

        return ApiResponse::created(
            (new UlasanResource($ulasan->load('penulis')))->resolve(),
            'Ulasan terkirim. Terima kasih.',
        );
    }

    public function update(UpdateReviewRequest $request, Ulasan $ulasan): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $ulasan = $this->reviews->update($ulasan, $user, [
            'rating' => $request->input('rating'),
            'komentar' => $request->input('komentar'),
            'tags' => $request->input('tags'),
        ], $request->file('foto'));

        return ApiResponse::success(
            (new UlasanResource($ulasan->load('penulis')))->resolve(),
            'Ulasan diperbarui.',
        );
    }

    public function reply(ReplyReviewRequest $request, Ulasan $ulasan): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $ulasan = $this->reviews->reply($ulasan, $user, (string) $request->string('balasan'));

        return ApiResponse::success(
            (new UlasanResource($ulasan->load('penulis')))->resolve(),
            'Balasan ulasan terkirim.',
        );
    }

    public function forJasa(Jasa $jasa): JsonResponse
    {
        if (! $jasa->isPubliclyVisible()) {
            return ApiResponse::error('Jasa tidak ditemukan.', 404, 'NOT_FOUND');
        }

        $items = $this->reviews->forJasa($jasa);

        return ApiResponse::success(UlasanResource::collection($items)->resolve(), 'Ulasan jasa.');
    }
}
