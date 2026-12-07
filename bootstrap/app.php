<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust reverse-proxy headers only when explicitly configured. Trusting
        // every proxy ("*") in production lets clients spoof X-Forwarded-For
        // and bypass IP-based throttling / audit logging. Set TRUSTED_PROXIES
        // to a comma-separated IP list, or "*" for local tunnels only.
        $trustedProxies = trim((string) env('TRUSTED_PROXIES', ''));

        if ($trustedProxies !== '') {
            $middleware->trustProxies(
                at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)),
            );
        }

        // Must run after TrustProxies so X-Forwarded-Host/Proto are trusted.
        // Fixes Storage::disk('public')->url() + asset() emitting
        // http://localhost:8000 behind an https dev tunnel (mixed-content).
        $middleware->append(\App\Http\Middleware\ForceTunnelRoot::class);

        // Spatie Permission middleware aliases.
        // NOTE: spatie/laravel-permission v6 moved these into the `Middleware`
        // namespace (singular). The previous `Middlewares` path does not exist
        // and threw a BindingResolutionException on every role-protected route.
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'listing.owner' => \App\Http\Middleware\EnsureListingOwner::class,
        ]);

        // Redirect guests to login for web pages; API routes get JSON 401.
        $middleware->redirectGuestsTo(fn ($request) => $request->expectsJson() || $request->is('api/*') ? null : '/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }
        });
    })->create();
