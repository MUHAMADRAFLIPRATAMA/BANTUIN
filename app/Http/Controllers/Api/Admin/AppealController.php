<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DecideAppealRequest;
use App\Http\Resources\BandingResource;
use App\Models\Banding;
use App\Models\User;
use App\Services\SanctionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppealController extends Controller
{
    public function __construct(private readonly SanctionService $sanctions) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['diajukan', 'diputus'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Banding::query()
            ->with(['sanksi', 'pemohon'])
            ->orderBy('status')
            ->orderByDesc('id');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, BandingResource::class, 'Antrean banding.');
    }

    public function decide(DecideAppealRequest $request, Banding $banding): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $banding = $this->sanctions->decideAppeal(
            $banding,
            $admin,
            (bool) $request->boolean('diterima'),
            (string) $request->string('catatan'),
        );

        return ApiResponse::success(
            (new BandingResource($banding->load('sanksi')))->resolve(),
            'Keputusan banding dicatat.',
        );
    }
}
