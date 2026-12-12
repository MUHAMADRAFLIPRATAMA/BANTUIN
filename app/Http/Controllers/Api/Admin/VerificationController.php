<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Verification\BulkApproveRequest;
use App\Http\Requests\Verification\RejectVerificationRequest;
use App\Http\Resources\VerifikasiResource;
use App\Models\User;
use App\Models\Verifikasi;
use App\Services\FileStorageService;
use App\Services\VerificationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VerificationController extends Controller
{
    public function __construct(
        private readonly VerificationService $verifications,
        private readonly FileStorageService $files,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_map(
                static fn (VerificationStatus $status): string => $status->value,
                VerificationStatus::cases(),
            ))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Verifikasi::query()
            ->with(['user', 'pemeriksa'])
            ->orderBy('status')
            ->orderBy('created_at');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, VerifikasiResource::class, 'Antrean verifikasi.');
    }

    public function show(Request $request, Verifikasi $verifikasi): JsonResponse
    {
        $this->authorize('viewDocuments', Verifikasi::class);

        $verifikasi->load(['user', 'pemeriksa']);

        $payload = (new VerifikasiResource($verifikasi))->resolve();
        $payload['dokumen'] = [
            'foto_ktm_url' => $this->files->signedUrl((string) $verifikasi->foto_ktm),
            'foto_selfie_url' => $this->files->signedUrl((string) $verifikasi->foto_selfie),
        ];

        return ApiResponse::success($payload, 'Detail pengajuan verifikasi.');
    }

    public function approve(Request $request, Verifikasi $verifikasi): JsonResponse
    {
        $this->authorize('process', Verifikasi::class);

        /** @var User $admin */
        $admin = $request->user();

        $this->verifications->approve($verifikasi, $admin);

        return ApiResponse::success(
            (new VerifikasiResource($verifikasi->fresh()->load(['user', 'pemeriksa'])))->resolve(),
            'Verifikasi disetujui. Badge terverifikasi aktif.',
        );
    }

    public function reject(RejectVerificationRequest $request, Verifikasi $verifikasi): JsonResponse
    {
        $this->authorize('process', Verifikasi::class);

        /** @var User $admin */
        $admin = $request->user();

        $this->verifications->reject($verifikasi, $admin, (string) $request->string('alasan'));

        return ApiResponse::success(
            (new VerifikasiResource($verifikasi->fresh()->load(['user', 'pemeriksa'])))->resolve(),
            'Verifikasi ditolak dengan alasan tercatat.',
        );
    }

    public function bulkApprove(BulkApproveRequest $request): JsonResponse
    {
        $this->authorize('process', Verifikasi::class);

        /** @var User $admin */
        $admin = $request->user();

        /** @var array<int, string> $ids */
        $ids = $request->input('ids', []);

        $count = $this->verifications->bulkApprove($ids, $admin);

        return ApiResponse::success(['disetujui' => $count], sprintf('%d pengajuan disetujui.', $count));
    }
}
