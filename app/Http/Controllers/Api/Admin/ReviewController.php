<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HideReviewRequest;
use App\Http\Resources\UlasanResource;
use App\Models\Ulasan;
use App\Models\User;
use App\Services\ReviewService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function hide(HideReviewRequest $request, Ulasan $ulasan): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $ulasan = $this->reviews->hide($ulasan, $admin, (string) $request->string('alasan'));

        return ApiResponse::success(
            (new UlasanResource($ulasan->load('penulis')))->resolve(),
            'Ulasan disembunyikan dengan alasan tercatat.',
        );
    }
}
