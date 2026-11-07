<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the applicant portal and the HRD dashboard from separate addresses
 * when HRD_URL is configured. Without HRD_URL both share one address.
 */
class EnsurePortal
{
    public function handle(Request $request, Closure $next, string $portal): Response
    {
        $hrdUrl = config('app.hrd_url');

        if (! $hrdUrl) {
            return $next($request);
        }

        $onHrdAddress = $request->getSchemeAndHttpHost() === rtrim($hrdUrl, '/');

        if ($portal === 'applicant' && $onHrdAddress && $request->is('/')) {
            return redirect()->route('hrd.dashboard');
        }

        abort_unless($onHrdAddress === ($portal === 'hrd'), 404);

        return $next($request);
    }
}
