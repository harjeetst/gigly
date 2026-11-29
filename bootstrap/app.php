<?php

declare(strict_types=1);

use App\Domain\Shared\Exceptions\DomainRuleException;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureNotSuspended;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Sentry\Laravel\Integration;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web', 'auth']])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignRequestId::class);
        $middleware->preventRequestForgery(except: ['webhooks/*']);
        $middleware->append(SecurityHeaders::class);
        $middleware->appendToGroup('web', EnsureNotSuspended::class);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'active' => EnsureNotSuspended::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);
        $exceptions->dontReport(DomainRuleException::class);
        $exceptions->render(function (DomainRuleException $e, Request $request) {
            if ($request->is('api/*')) {
                return null;
            }

            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], $e->status)
                : back()->with('error', $e->getMessage());
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
