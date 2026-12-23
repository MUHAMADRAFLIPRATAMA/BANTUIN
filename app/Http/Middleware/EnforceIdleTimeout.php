<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\TokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sesi berakhir otomatis setelah 30 menit tidak aktif (FR-A03).
 *
 * Aktivitas dilacak per token di cache agar tidak bergantung pada
 * pembaruan last_used_at milik Sanctum.
 */
class EnforceIdleTimeout
{
    public function __construct(private readonly TokenService $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($token instanceof TransientToken && $request->hasSession()) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi transient tidak didukung pada API bearer.',
                'code' => 'UNAUTHENTICATED',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $token instanceof PersonalAccessToken) {
            return $next($request);
        }

        $minutes = (int) config('kampusjasa.auth.idle_timeout_minutes', 30);
        $key = 'auth:activity:'.$token->getKey();
        $lastActivity = Cache::get($key);
        $cacheMiss = $lastActivity === null;

        if ($cacheMiss) {
            // A missing entry must not resurrect an old token. New tokens use
            // their creation time as the initial activity timestamp.
            $lastActivity = $token->created_at?->getTimestamp() ?? time();
        }

        if ($lastActivity !== null && (time() - (int) $lastActivity) > ($minutes * 60)) {
            Cache::forget($key);
            $this->tokens->revokeRefreshForAccessToken($user, (int) $token->getKey());
            $token->delete();

            return response()->json([
                'success' => false,
                'message' => 'Sesi berakhir karena tidak ada aktivitas. Silakan masuk kembali.',
                'code' => 'SESSION_IDLE',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $cacheTtl = now()
            ->addDays((int) config('kampusjasa.auth.refresh_token_ttl_days', 30))
            ->addMinutes($minutes + 1);

        Cache::put($key, $cacheMiss ? $lastActivity : time(), $cacheTtl);

        return $next($request);
    }
}
