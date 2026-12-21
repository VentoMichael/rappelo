<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects webhook calls that were not signed by Twilio with our auth token.
 * See https://www.twilio.com/docs/usage/webhooks/webhooks-security
 */
class ValidateTwilioSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = config('services.twilio.auth_token');

        if (blank($token)) {
            abort_if(app()->isProduction(), 403, 'Twilio auth token is not configured.');

            return $next($request);
        }

        $payload = $request->fullUrl();
        $parameters = $request->post();
        ksort($parameters);

        foreach ($parameters as $key => $value) {
            $payload .= $key.(is_array($value) ? implode('', $value) : $value);
        }

        $expected = base64_encode(hash_hmac('sha1', $payload, $token, true));

        abort_unless(hash_equals($expected, (string) $request->header('X-Twilio-Signature')), 403);

        return $next($request);
    }
}
