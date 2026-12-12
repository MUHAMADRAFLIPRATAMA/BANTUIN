<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Verification\SubmitVerificationRequest;
use App\Http\Resources\VerifikasiResource;
use App\Models\User;
use App\Models\Verifikasi;
use App\Services\TermsService;
use App\Services\VerificationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function __construct(
        private readonly VerificationService $verifications,
        private readonly TermsService $terms,
    ) {}

    public function store(SubmitVerificationRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->terms->requireAcceptedCurrent($user);

        $verifikasi = $this->verifications->submit(
            $user,
            $request->file('foto_ktm'),
            $request->file('foto_selfie'),
        );

        return ApiResponse::created(
            (new VerifikasiResource($verifikasi))->resolve(),
            'Pengajuan verifikasi diterima dan menunggu peninjauan admin.',
        );
    }

    public function mine(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $verifikasi = Verifikasi::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        if ($verifikasi === null) {
            return ApiResponse::success(null, 'Belum ada pengajuan verifikasi.');
        }

        return ApiResponse::success(
            (new VerifikasiResource($verifikasi))->resolve(),
            'Status pengajuan verifikasi.',
        );
    }
}
