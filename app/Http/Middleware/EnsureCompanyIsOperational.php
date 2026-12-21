<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A suspended or cancelled artisan only sees the subscription page.
 */
class EnsureCompanyIsOperational
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->company?->isOperational() !== true) {
            return redirect()->route('app.subscription');
        }

        return $next($request);
    }
}
