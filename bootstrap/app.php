<?php

declare(strict_types=1);

use App\Exceptions\BusinessException;
use App\Http\Middleware\EnforceIdleTimeout;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureNoActiveRestriction;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTermsAccepted;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\Idempotency;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Keep the original unversioned URL as a compatibility alias.
            Route::middleware('api')->prefix('api')->name('legacy.')->group(__DIR__.'/../routes/api.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append([
            ForceHttps::class,
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'role' => EnsureRole::class,
            'active.account' => EnsureAccountActive::class,
            'auth.idle' => EnforceIdleTimeout::class,
            'idempotent' => Idempotency::class,
            'terms.accepted' => EnsureTermsAccepted::class,
            'no.restriction' => EnsureNoActiveRestriction::class,
        ]);

        $proxies = env('TRUSTED_PROXIES');

        if (is_string($proxies) && $proxies !== '') {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (BusinessException $e, Request $request) {
            return $e->render($request);
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/v1/me')) {
                $bearer = (string) $request->bearerToken();
                logger()->warning('auth_me_unauthenticated', [
                    'has_bearer' => $bearer !== '',
                    'bearer_length' => strlen($bearer),
                    'bearer_hash' => $bearer !== '' ? substr(hash('sha256', $bearer), 0, 12) : null,
                ]);
            }
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid. Silakan masuk terlebih dahulu.',
                'code' => 'UNAUTHENTICATED',
            ], 401);
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Anda tidak berwenang melakukan tindakan ini.',
                'code' => 'FORBIDDEN',
            ], 403);
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Data yang dikirim tidak valid.',
                'code' => 'VALIDATION_ERROR',
                'errors' => $e->errors(),
            ], 422);
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Data atau halaman tidak ditemukan.',
                'code' => 'NOT_FOUND',
            ], 404);
        });

        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $retryAfter = $e->getHeaders()['Retry-After'] ?? null;

            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak permintaan. Silakan coba lagi nanti.',
                'code' => 'TOO_MANY_REQUESTS',
            ], 429, $retryAfter !== null ? ['Retry-After' => (string) $retryAfter] : []);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $status = $e->getStatusCode();

            return response()->json([
                'success' => false,
                'message' => $status >= 500
                    ? 'Terjadi gangguan pada layanan. Silakan coba lagi.'
                    : 'Permintaan tidak dapat diproses.',
                'code' => 'HTTP_ERROR',
            ], $status);
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.',
                'code' => 'SERVER_ERROR',
            ], 500);
        });
    })->create();
