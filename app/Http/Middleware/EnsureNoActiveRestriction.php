<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\SanctionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi fitur transaksi bagi akun yang sedang dalam sanksi pembatasan
 * (FR-M07, Bab 7.7).
 */
class EnsureNoActiveRestriction
{
    public function __construct(private readonly SanctionService $sanctions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null) {
            $sanction = $this->sanctions->activeRestriction($user);

            if ($sanction !== null && $sanction->tingkat->value === 'pembatasan') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda sedang dalam pembatasan fitur. Anda belum dapat melakukan transaksi baru.',
                    'code' => 'ACCOUNT_RESTRICTED',
                    'meta' => [
                        'sanksi_id' => $sanction->public_id,
                        'selesai' => $sanction->selesai?->toIso8601String(),
                    ],
                ], Response::HTTP_FORBIDDEN);
            }
        }

        return $next($request);
    }
}
