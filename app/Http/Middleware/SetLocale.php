<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the interface language. In order: a ?lang= link (remembered in the
 * session when there is one), the signed-in user's choice, the session,
 * the browser's language, then French.
 *
 * Public pages run without a session: there the ?lang= parameter is carried
 * from page to page by the forms and links themselves.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $requested = $request->query('lang');
        $hasSession = $request->hasSession();

        if (Locales::isSupported($requested) && $hasSession) {
            $request->session()->put('locale', $requested);
        }

        $locale = collect([
            $requested,
            $request->input('lang'),
            $request->user()?->locale,
            $hasSession ? $request->session()->get('locale') : null,
            Locales::fromBrowser($request),
        ])->first(fn (mixed $candidate): bool => Locales::isSupported($candidate)) ?? Locales::DEFAULT;

        App::setLocale($locale);

        return $next($request);
    }
}
