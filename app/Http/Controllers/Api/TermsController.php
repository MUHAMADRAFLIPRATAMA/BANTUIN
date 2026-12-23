<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\TermsContext;
use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Terms\AcceptTermsRequest;
use App\Http\Resources\TermsAcceptanceResource;
use App\Http\Resources\TermsVersionResource;
use App\Models\TermsAcceptance;
use App\Models\TermsVersion;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TermsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TermsController extends Controller
{
    public function __construct(
        private readonly TermsService $terms,
        private readonly AuditLogger $audit,
    ) {}

    public function current(): JsonResponse
    {
        $version = $this->terms->current();

        if ($version === null) {
            throw new BusinessException('Belum ada versi Syarat dan Ketentuan.', 'TERMS_UNAVAILABLE', 404);
        }

        return ApiResponse::success((new TermsVersionResource($version))->resolve(), 'Syarat dan Ketentuan berlaku.');
    }

    public function show(string $nomorVersi): JsonResponse
    {
        $version = TermsVersion::query()->where('nomor_versi', $nomorVersi)->first();

        if ($version === null) {
            throw BusinessException::notFound('Versi Syarat dan Ketentuan tidak ditemukan.');
        }

        return ApiResponse::success((new TermsVersionResource($version))->resolve(), 'Versi Syarat dan Ketentuan.');
    }

    public function accept(AcceptTermsRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $version = TermsVersion::query()->where('public_id', (string) $request->string('terms_version_id'))->first();

        if ($version === null) {
            throw BusinessException::notFound('Versi Syarat dan Ketentuan tidak ditemukan.');
        }

        $context = TermsContext::tryFrom((string) $request->input('konteks', 'pembaruan')) ?? TermsContext::Pembaruan;

        $acceptance = $this->terms->accept($user, $version, $context);

        $this->audit->log(
            aksi: 'terms.persetujuan',
            entitas: 'terms_acceptance',
            entitasId: $acceptance->id,
            after: ['nomor_versi' => $version->nomor_versi, 'konteks' => $context->value],
            actor: $user,
        );

        return ApiResponse::success(
            (new TermsAcceptanceResource($acceptance->loadMissing('versi')))->resolve(),
            'Persetujuan Syarat dan Ketentuan tercatat.',
        );
    }

    public function myAcceptances(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $paginator = TermsAcceptance::query()
            ->with('versi')
            ->where('user_id', $user->id)
            ->orderByDesc('diterima_pada')
            ->paginate((int) ($filters['per_page'] ?? 20));

        return ApiResponse::paginatedCollection(
            $paginator,
            TermsAcceptanceResource::class,
            'Riwayat persetujuan Syarat dan Ketentuan.',
        );
    }
}
