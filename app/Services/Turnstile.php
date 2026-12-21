<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile, the invisible anti-robot check on the public form.
 * Off until keys are configured. If Cloudflare cannot be reached, the request
 * is let through: losing a real client is worse than letting one spam in.
 */
class Turnstile
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function isEnabled(): bool
    {
        return filled(config('rappelo.turnstile.site_key')) && filled(config('rappelo.turnstile.secret'));
    }

    public function siteKey(): ?string
    {
        return config('rappelo.turnstile.site_key');
    }

    public function passes(?string $token, ?string $ip): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        if (blank($token)) {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post(self::VERIFY_URL, [
                'secret' => config('rappelo.turnstile.secret'),
                'response' => $token,
                'remoteip' => $ip,
            ]);
        } catch (ConnectionException $exception) {
            Log::warning('Turnstile unreachable, form accepted.', ['error' => $exception->getMessage()]);

            return true;
        }

        return $response->successful() && $response->json('success') === true;
    }
}
