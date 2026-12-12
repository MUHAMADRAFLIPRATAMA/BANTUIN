<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\TermsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak transaksi tanpa persetujuan S&K versi terbaru (FR-M02, BR-18).
 */
class EnsureTermsAccepted
{
    public function __construct(private readonly TermsService $terms) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null) {
            $this->terms->requireAcceptedCurrent($user);
        }

        return $next($request);
    }
}
