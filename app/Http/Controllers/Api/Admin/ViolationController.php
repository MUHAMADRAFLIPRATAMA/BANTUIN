<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\SanctionLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewViolationRequest;
use App\Http\Resources\PelanggaranResource;
use App\Models\Pelanggaran;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\SanctionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ViolationController extends Controller
{
    public function __construct(
        private readonly SanctionService $sanctions,
        private readonly NotificationService $notifications,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['menunggu', 'terbukti', 'tidak_terbukti', 'tercatat'])],
            'tingkat' => ['nullable', 'string', Rule::in(['ringan', 'sedang', 'berat'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Pelanggaran::query()
            ->with('user')
            ->orderByDesc('id');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['tingkat'])) {
            $query->where('tingkat', $filters['tingkat']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, PelanggaranResource::class, 'Antrean pelanggaran.');
    }

    public function review(ReviewViolationRequest $request, Pelanggaran $pelanggaran): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $proven = (bool) $request->boolean('terbukti');
        $note = (string) $request->string('catatan');

        $pelanggaran->forceFill([
            'status' => $proven ? 'terbukti' : 'tidak_terbukti',
            'catatan_admin' => $note,
            'ditinjau_oleh' => $admin->id,
            'ditinjau_pada' => now(),
        ])->save();

        if ($proven) {
            $level = $request->filled('sanksi_tingkat')
                ? SanctionLevel::from((string) $request->string('sanksi_tingkat'))
                : $this->defaultLevelFor($pelanggaran);

            $until = $request->filled('sanksi_sampai')
                ? Carbon::parse((string) $request->string('sanksi_sampai'))
                : null;

            $this->sanctions->apply(
                $pelanggaran->user,
                $pelanggaran,
                $level,
                $note,
                $until,
                $admin,
            );
        } else {
            $this->notifications->notify(
                $pelanggaran->user,
                'pelanggaran',
                'Hasil Tinjauan Laporan',
                'Laporan pelanggaran terhadap akun Anda tidak terbukti. '.$note,
                ['pelanggaran_id' => $pelanggaran->public_id],
            );
        }

        $this->audit->log('pelanggaran.tinjau', 'pelanggaran', $pelanggaran->id, null, [
            'terbukti' => $proven,
            'catatan' => $note,
        ], $admin);

        return ApiResponse::success(
            (new PelanggaranResource($pelanggaran->fresh()->load('user')))->resolve(),
            $proven ? 'Pelanggaran terbukti dan sanksi dijatuhkan.' : 'Laporan ditutup tanpa sanksi.',
        );
    }

    private function defaultLevelFor(Pelanggaran $pelanggaran): SanctionLevel
    {
        return match ($pelanggaran->tingkat->value) {
            'berat' => SanctionLevel::Blokir,
            'sedang' => SanctionLevel::Penangguhan,
            default => SanctionLevel::Peringatan,
        };
    }
}
