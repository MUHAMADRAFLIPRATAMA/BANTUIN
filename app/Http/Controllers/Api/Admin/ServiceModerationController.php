<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HideServiceRequest;
use App\Http\Resources\JasaResource;
use App\Models\Jasa;
use App\Models\User;
use App\Services\ServiceManagementService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceModerationController extends Controller
{
    public function __construct(private readonly ServiceManagementService $services) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(array_map(
                static fn (ServiceStatus $status): string => $status->value,
                ServiceStatus::cases(),
            ))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Jasa::query()
            ->with(['kategori', 'foto', 'penyedia.penyediaProfil'])
            ->orderByDesc('created_at');

        if (isset($filters['q']) && trim((string) $filters['q']) !== '') {
            $term = '%'.trim((string) $filters['q']).'%';
            $query->where(function ($builder) use ($term): void {
                $builder->where('judul', 'ilike', $term)->orWhere('deskripsi', 'ilike', $term);
            });
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, JasaResource::class, 'Daftar jasa untuk moderasi.');
    }

    public function hide(HideServiceRequest $request, Jasa $jasa): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $this->services->hide($jasa, $admin, (string) $request->string('alasan'));

        return ApiResponse::success(
            (new JasaResource($jasa->fresh()->load(['kategori', 'foto', 'penyedia.penyediaProfil'])))->resolve(),
            'Jasa disembunyikan dengan alasan tercatat.',
        );
    }

    public function restore(Request $request, Jasa $jasa): JsonResponse
    {
        $jasa->forceFill(['status' => ServiceStatus::Aktif, 'alasan_moderasi' => null])->save();

        return ApiResponse::success(
            (new JasaResource($jasa->fresh()->load(['kategori', 'foto', 'penyedia.penyediaProfil'])))->resolve(),
            'Jasa ditayangkan kembali.',
        );
    }
}
