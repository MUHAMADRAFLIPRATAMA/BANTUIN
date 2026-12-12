<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak transaksi dari akun yang ditangguhkan/diblokir (FR-B06, FR-M13).
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->status !== UserStatus::Aktif) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sedang dibatasi. Hubungi admin untuk informasi lebih lanjut.',
                'code' => 'ACCOUNT_RESTRICTED',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
