<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isSuspended()) {
            if ($request->is('api/*') || ! $request->hasSession()) {
                abort(403, __('This account is suspended.'));
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->with('error', __('This account is suspended.'));
        }

        return $next($request);
    }
}
