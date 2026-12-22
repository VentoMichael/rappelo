<?php

use App\Http\Middleware\EnsureCompanyIsOperational;
use App\Http\Middleware\EnsureUserHasCompany;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ValidateTwilioSignature;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('public')->group(base_path('routes/public.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // A web server or tunnel on this machine ends HTTPS for us. Without this,
        // links would start with http:// and Twilio signatures would not match.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        // Password reset links are built from the address of the request: only ours is accepted.
        $middleware->trustHosts();

        // A new password signs out every other device.
        $middleware->authenticateSessions();

        // Public form, iframe, tracking page and webhooks: no session, no CSRF.
        $middleware->group('public', [
            SubstituteBindings::class,
            SecurityHeaders::class,
            SetLocale::class,
        ]);

        $middleware->web(append: [SecurityHeaders::class, SetLocale::class]);

        // Stripe webhooks (Laravel Cashier) are verified by their signature.
        $middleware->validateCsrfTokens(except: ['stripe/*']);

        $middleware->alias([
            'company' => EnsureUserHasCompany::class,
            'operational' => EnsureCompanyIsOperational::class,
            'twilio' => ValidateTwilioSignature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
