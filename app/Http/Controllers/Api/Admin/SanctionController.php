<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\SanctionLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ManualSanctionRequest;
use App\Http\Resources\SanksiResource;
use App\Models\Sanksi;
use App\Models\User;
use App\Services\SanctionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class SanctionController extends Controller
{
    public function __construct(private readonly SanctionService $sanctions) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'tingkat' => ['nullable', 'string', Rule::in(array_map(
                static fn (SanctionLevel $level): string => $level->value,
                SanctionLevel::cases(),
            ))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Sanksi::query()->with('user')->orderByDesc('id');

        if (isset($filters['tingkat'])) {
            $query->where('tingkat', $filters['tingkat']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, SanksiResource::class, 'Daftar sanksi.');
    }

    public function manual(ManualSanctionRequest $request, User $user): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $until = $request->filled('sampai')
            ? Carbon::parse((string) $request->string('sampai'))
            : null;

        $sanksi = $this->sanctions->apply(
            $user,
            null,
            SanctionLevel::from((string) $request->string('tingkat')),
            (string) $request->string('alasan'),
            $until,
            $admin,
        );

        return ApiResponse::created(
            (new SanksiResource($sanksi->load('user')))->resolve(),
            'Sanksi manual dijatuhkan.',
        );
    }

    public function userSanctions(User $user): JsonResponse
    {
        $items = Sanksi::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(SanksiResource::collection($items)->resolve(), 'Riwayat sanksi pengguna.');
    }
}
