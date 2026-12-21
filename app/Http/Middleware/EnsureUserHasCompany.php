<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasCompany
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->company === null, 403, __('Ce compte n\'est lié à aucun artisan.'));

        return $next($request);
    }
}
