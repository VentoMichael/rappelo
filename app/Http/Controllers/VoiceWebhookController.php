<?php

namespace App\Http\Controllers;

use App\Jobs\HandleMissedCall;
use App\Models\Company;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;

/**
 * Twilio calls this when a call the artisan did not answer is forwarded to
 * their Rappelo number. We answer with a short spoken message and hang up;
 * the SMS is sent from a queued job so Twilio gets its answer immediately.
 */
class VoiceWebhookController extends Controller
{
    public function __invoke(Request $request, Company $company): Response
    {
        if (filled($request->input('CallSid'))) {
            HandleMissedCall::dispatch($company, $request->input('From'), (string) $request->input('CallSid'));
        }

        $locale = $company->preferredLocale();
        $voice = Locales::voice($locale);
        App::setLocale($locale);

        return response()
            ->view('webhooks.voice', [
                'message' => $company->spokenMessage(),
                'voice' => $voice['voice'],
                'language' => $voice['language'],
            ])
            ->header('Content-Type', 'text/xml');
    }
}
