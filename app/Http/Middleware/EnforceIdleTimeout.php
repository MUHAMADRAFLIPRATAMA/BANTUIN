<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sesi berakhir otomatis setelah 30 menit tidak aktif (FR-A03).
 *
 * Aktivitas dilacak per token di cache agar tidak bergantung pada
 * pembaruan last_used_at milik Sanctum.
 */
class EnforceIdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return $next($request);
        }

        $minutes = (int) config('kampusjasa.auth.idle_timeout_minutes', 30);
        $key = 'auth:activity:'.$token->getKey();
        $lastActivity = Cache::get($key);

        if ($lastActivity !== null && (time() - (int) $lastActivity) > ($minutes * 60)) {
            Cache::forget($key);
            $token->delete();

            return response()->json([
                'success' => false,
                'message' => 'Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.',
                'code' => 'SESSION_IDLE',
            ], Response::HTTP_UNAUTHORIZED);
        }

        Cache::put($key, time(), now()->addMinutes($minutes));

        return $next($request);
    }
}
