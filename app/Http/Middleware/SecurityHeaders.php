<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk seluruh respons (NFR-07, OWASP ASVS).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->remove('X-Powered-By');
        $response->headers->remove('X-Frame-Options');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=(), payment=()');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set(
            'Cross-Origin-Resource-Policy',
            $request->is('storage/*') ? 'cross-origin' : 'same-site',
        );
        $response->headers->set('Cross-Origin-Embedder-Policy', 'credentialless');
        $response->headers->set('Cache-Control', 'no-store, private');

        if ($request->is('api/*')) {
            $response->headers->set(
                'Content-Security-Policy',
                "default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'",
            );
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        if ($request->secure() || app()->environment('production')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age='.config('kampusjasa.security.hsts_max_age', 31536000).'; includeSubDomains',
            );
        }

        $requestId = $request->headers->get('X-Request-Id');

        if (is_string($requestId) && $requestId !== '' && preg_match('/^[A-Za-z0-9\-_.]{8,64}$/', $requestId) === 1) {
            $response->headers->set('X-Request-Id', $requestId);
        }

        return $response;
    }
}
