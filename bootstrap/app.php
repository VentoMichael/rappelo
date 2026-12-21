<?php

use App\Http\Middleware\EnsureCompanyIsOperational;
use App\Http\Middleware\EnsureUserHasCompany;
use App\Http\Middleware\RestrictFraming;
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
        // Public form, iframe, tracking page and webhooks: no session, no CSRF.
        $middleware->group('public', [
            SubstituteBindings::class,
            RestrictFraming::class,
            SetLocale::class,
        ]);

        $middleware->web(append: [RestrictFraming::class, SetLocale::class]);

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
