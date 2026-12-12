<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Paksa HTTPS di produksi (NFR-07).
 */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        $shouldForce = (bool) config('kampusjasa.security.force_https')
            || app()->environment('production');

        if ($shouldForce && ! $request->secure() && ! $request->is('api/health')) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
