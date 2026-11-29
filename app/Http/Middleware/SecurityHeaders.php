<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Third-party dashboards and the API docs ship their own inline assets.
        if (! $request->is('horizon*', 'pulse*', 'telescope*', 'docs/*') && ! app()->hasDebugModeEnabled()) {
            $reverb = config('gigly.reverb_public');
            $ws = ($reverb['scheme'] === 'https' ? 'wss' : 'ws').'://'.$reverb['host'].':'.$reverb['port'];

            // 'unsafe-eval' and 'unsafe-inline' are required by Alpine (bundled with Livewire).
            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob:",
                "font-src 'self' data:",
                "connect-src 'self' {$ws}",
                "object-src 'none'",
                "base-uri 'self'",
                "frame-ancestors 'none'",
                "form-action 'self' https://checkout.stripe.com",
            ]));
        }

        return $response;
    }
}
