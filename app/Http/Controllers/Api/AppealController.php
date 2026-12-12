<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compliance\StoreAppealRequest;
use App\Http\Resources\BandingResource;
use App\Http\Resources\SanksiResource;
use App\Models\Banding;
use App\Models\Sanksi;
use App\Models\User;
use App\Services\SanctionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppealController extends Controller
{
    public function __construct(private readonly SanctionService $sanctions) {}

    public function mySanctions(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $items = Sanksi::query()->where('user_id', $user->id)->orderByDesc('id')->get();

        return ApiResponse::success(SanksiResource::collection($items)->resolve(), 'Sanksi saya.');
    }

    public function store(StoreAppealRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $sanksi = Sanksi::query()->where('public_id', (string) $request->string('sanksi_id'))->firstOrFail();

        $banding = $this->sanctions->appeal($sanksi, $user, (string) $request->string('alasan'));

        return ApiResponse::created(
            (new BandingResource($banding->load('sanksi')))->resolve(),
            'Banding diajukan dan akan diperiksa admin berbeda.',
        );
    }

    public function mine(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $items = Banding::query()
            ->with('sanksi')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(BandingResource::collection($items)->resolve(), 'Banding saya.');
    }
}
