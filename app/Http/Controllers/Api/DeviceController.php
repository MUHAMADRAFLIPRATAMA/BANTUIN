<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\Time;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $currentId = $user->currentTokenId();

        $devices = $user->tokens()
            ->orderByDesc('last_used_at')
            ->get()
            ->map(fn ($token): array => [
                'id' => $token->id,
                'nama_perangkat' => $token->name,
                'terakhir_dipakai' => Time::toApi($token->last_used_at),
                'dibuat_pada' => Time::toApi($token->created_at),
                'kedaluwarsa_pada' => Time::toApi($token->expires_at),
                'perangkat_ini' => $token->id === $currentId,
            ]);

        return ApiResponse::success($devices, 'Daftar perangkat aktif.');
    }

    public function destroy(Request $request, int $tokenId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $deleted = $user->tokens()->where('id', $tokenId)->delete();

        if ($deleted === 0) {
            return ApiResponse::error('Perangkat tidak ditemukan.', 404, 'NOT_FOUND');
        }

        return ApiResponse::success(null, 'Perangkat telah dikeluarkan.');
    }
}
