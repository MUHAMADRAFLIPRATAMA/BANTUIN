<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idempotency key untuk operasi pembayaran/refund/payout (FR-G02, NFR-20).
 * Permintaan berulang dengan kunci sama mengembalikan respons tersimpan.
 */
class Idempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post')) {
            return $next($request);
        }

        $clientKey = $request->header('Idempotency-Key');

        if (! is_string($clientKey) || trim($clientKey) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Header Idempotency-Key wajib diisi untuk operasi ini.',
                'code' => 'IDEMPOTENCY_KEY_REQUIRED',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (preg_match('/^[A-Za-z0-9\-_.:]{8,128}$/', $clientKey) !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'Format Idempotency-Key tidak valid.',
                'code' => 'IDEMPOTENCY_KEY_INVALID',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $userId = $request->user()?->getAuthIdentifier() ?? 'guest';
        $routeName = $request->route()?->getName();
        $operation = is_string($routeName) && $routeName !== '' ? $routeName : $request->path();
        $operation = (string) preg_replace('/^legacy\./', '', $operation);
        $cacheKey = 'idem:'.$userId.':'.hash('sha256', $request->method().'|'.$operation.'|'.$clientKey);
        $ttl = now()->addHours((int) config('kampusjasa.payments.idempotency_ttl_hours', 24));

        $stored = Cache::get($cacheKey);

        if (is_array($stored) && isset($stored['status'], $stored['body'])) {
            return response($stored['body'], (int) $stored['status'])
                ->header('Content-Type', 'application/json')
                ->header('Idempotent-Replayed', 'true');
        }

        $lock = Cache::lock($cacheKey.':lock', 10);

        if (! $lock->get()) {
            return response()->json([
                'success' => false,
                'message' => 'Permintaan dengan kunci yang sama sedang diproses.',
                'code' => 'IDEMPOTENCY_IN_PROGRESS',
            ], Response::HTTP_CONFLICT);
        }

        try {
            $response = $next($request);

            if ($response->getStatusCode() < 500) {
                Cache::put($cacheKey, [
                    'status' => $response->getStatusCode(),
                    'body' => $response->getContent(),
                ], $ttl);
            }

            return $response;
        } finally {
            $lock->release();
        }
    }
}
