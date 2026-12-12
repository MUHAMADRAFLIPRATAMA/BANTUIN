<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RestoreUserRequest;
use App\Http\Requests\Admin\RestrictUserRequest;
use App\Http\Resources\RiwayatStatusAkunResource;
use App\Http\Resources\UserResource;
use App\Models\RiwayatStatusAkun;
use App\Models\User;
use App\Services\UserModerationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class UserModerationController extends Controller
{
    public function __construct(private readonly UserModerationService $moderation) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(array_map(
                static fn (UserStatus $status): string => $status->value,
                UserStatus::cases(),
            ))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = User::query()->orderByDesc('created_at');

        if (isset($filters['q']) && trim((string) $filters['q']) !== '') {
            $term = '%'.trim((string) $filters['q']).'%';
            $query->where(function ($builder) use ($term): void {
                $builder->where('nama', 'ilike', $term)->orWhere('email', 'ilike', $term);
            });
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, UserResource::class, 'Daftar pengguna.');
    }

    public function restrict(RestrictUserRequest $request, User $user): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $status = UserStatus::from((string) $request->string('status'));
        $until = $request->input('sampai');
        $carbon = is_string($until) && $until !== '' ? Carbon::parse($until) : null;

        $riwayat = $this->moderation->restrict(
            $user,
            $admin,
            $status,
            (string) $request->string('alasan'),
            $carbon,
        );

        return ApiResponse::success(
            (new RiwayatStatusAkunResource($riwayat))->resolve(),
            'Status akun diperbarui menjadi '.$status->label().'.',
        );
    }

    public function restore(RestoreUserRequest $request, User $user): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $riwayat = $this->moderation->restore($user, $admin, (string) $request->string('alasan'));

        return ApiResponse::success(
            (new RiwayatStatusAkunResource($riwayat))->resolve(),
            'Akun diaktifkan kembali.',
        );
    }

    public function statusHistory(User $user): JsonResponse
    {
        $items = RiwayatStatusAkun::query()
            ->with('admin')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(
            RiwayatStatusAkunResource::collection($items)->resolve(),
            'Riwayat status akun.',
        );
    }
}
