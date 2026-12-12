<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\StatusCocok;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyBankAccountRequest;
use App\Http\Resources\RekeningPenyediaResource;
use App\Models\RekeningPenyedia;
use App\Models\User;
use App\Services\BankAccountService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BankAccountController extends Controller
{
    public function __construct(private readonly BankAccountService $accounts) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status_cocok' => ['nullable', 'string', Rule::in(array_map(
                static fn (StatusCocok $status): string => $status->value,
                StatusCocok::cases(),
            ))],
            'dikonfirmasi_admin' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = RekeningPenyedia::query()
            ->with('penyedia')
            ->orderBy('dikonfirmasi_admin')
            ->orderByDesc('id');

        if (isset($filters['status_cocok'])) {
            $query->where('status_cocok', $filters['status_cocok']);
        }

        if (array_key_exists('dikonfirmasi_admin', $filters) && $filters['dikonfirmasi_admin'] !== null) {
            $query->where('dikonfirmasi_admin', (bool) $filters['dikonfirmasi_admin']);
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection($paginator, RekeningPenyediaResource::class, 'Antrean rekening pencairan.');
    }

    public function verify(VerifyBankAccountRequest $request, RekeningPenyedia $rekening): JsonResponse
    {
        $this->authorize('verify', RekeningPenyedia::class);

        /** @var User $admin */
        $admin = $request->user();

        $rekening = $this->accounts->verify(
            $rekening,
            $admin,
            (bool) $request->boolean('setuju'),
            $request->input('catatan'),
            (bool) $request->boolean('paksa_cocok'),
        );

        return ApiResponse::success(
            (new RekeningPenyediaResource($rekening->load('penyedia')))->resolve(),
            $rekening->dikonfirmasi_admin
                ? 'Rekening pencairan dikonfirmasi.'
                : 'Rekening pencairan ditolak.',
        );
    }
}
