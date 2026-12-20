<?php

use App\Http\Middleware\EnsureListingOwner;
use App\Http\Middleware\ForceTunnelRoot;
use App\Http\Middleware\RecordVisitor;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StoreCampaignAttributes;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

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
        $middleware->append(ForceTunnelRoot::class);
        $middleware->append(StoreCampaignAttributes::class);
        $middleware->append(RecordVisitor::class);
    $middleware->append(SecurityHeaders::class);

        // Spatie Permission middleware aliases.
        // NOTE: spatie/laravel-permission v6 moved these into the `Middleware`
        // namespace (singular). The previous `Middlewares` path does not exist
        // and threw a BindingResolutionException on every role-protected route.
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'listing.owner' => EnsureListingOwner::class,
        ]);

        // Gateway callbacks are verified by their drivers, not by a CSRF token.
        $middleware->validateCsrfTokens(except: ['payments/callback/*']);

        // Redirect guests to login for web pages; API routes get JSON 401.
        $middleware->redirectGuestsTo(fn ($request) => $request->expectsJson() || $request->is('api/*') ? null : '/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }
        });
    })->create();
