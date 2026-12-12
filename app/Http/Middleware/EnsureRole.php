<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC deny-by-default berdasarkan peran aktif (NFR-08).
 * Contoh: middleware('role:jasa') atau middleware('role:admin,jasa').
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid. Silakan masuk terlebih dahulu.',
                'code' => 'UNAUTHENTICATED',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($user->status !== UserStatus::Aktif) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda tidak dalam status aktif.',
                'code' => 'ACCOUNT_INACTIVE',
            ], Response::HTTP_FORBIDDEN);
        }

        $allowed = array_map('trim', $roles);

        if (! in_array($user->role_aktif->value, $allowed, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berwenang mengakses sumber daya ini.',
                'code' => 'FORBIDDEN_ROLE',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
