<?php

namespace App\Http\Controllers;

use App\Jobs\HandleMissedCall;
use App\Models\Company;
use App\Support\Locales;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;

/**
 * Twilio calls this when a call the artisan did not answer is forwarded to
 * their Rappelo number. We answer with a short spoken message and hang up;
 * the SMS is sent from a queued job so Twilio gets its answer immediately.
 */
class VoiceWebhookController extends Controller
{
    /**
     * The same address for every number: the number that was called tells whose call it is.
     */
    public function shared(Request $request): Response
    {
        $number = PhoneNumber::normalize($request->input('To'));
        $company = $number === null ? null : Company::query()->firstWhere('twilio_number', $number);

        if ($company === null) {
            Log::warning('Call to a Rappelo number that belongs to no artisan.', ['number' => $number]);

            return $this->say(__('Bonjour. Ce numéro n\'est plus attribué. Au revoir.', locale: Locales::DEFAULT), Locales::DEFAULT);
        }

        return $this->company($request, $company);
    }

    public function company(Request $request, Company $company): Response
    {
        if (filled($request->input('CallSid'))) {
            HandleMissedCall::dispatch($company, $request->input('From'), (string) $request->input('CallSid'));
        }

        $locale = $company->preferredLocale();
        App::setLocale($locale);

        return $this->say($company->spokenMessage(), $locale);
    }

    private function say(string $message, string $locale): Response
    {
        $voice = Locales::voice($locale);

        return response()
            ->view('webhooks.voice', [
                'message' => $message,
                'voice' => $voice['voice'],
                'language' => $voice['language'],
            ])
            ->header('Content-Type', 'text/xml');
    }
}
