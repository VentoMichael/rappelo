<?php

namespace App\Http\Controllers;

use App\Actions\Leads\ChooseSlot;
use App\Actions\Leads\RequestReschedule;
use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\ValidationException;

/**
 * The client's tracking page, reached through the long random token sent by SMS or e-mail.
 * Like the public form, it works without session.
 */
class TrackingController extends Controller
{
    private const NOTICES = [
        'confirme' => 'Votre rendez-vous est confirmé. Vous recevrez un rappel la veille.',
        'presence' => 'Merci, votre présence est confirmée.',
        'deplacement' => 'C\'est noté : l\'artisan va vous proposer de nouveaux créneaux.',
    ];

    public function show(Request $request, string $token): Response
    {
        return $this->page($request, $this->lead($token));
    }

    public function chooseSlot(Request $request, string $token, ChooseSlot $chooseSlot): Response|RedirectResponse
    {
        $lead = $this->lead($token);

        try {
            $chooseSlot->handle($lead, (int) $request->input('slot'));
        } catch (ValidationException $exception) {
            return $this->page($request, $lead->fresh(), $exception->validator->errors()->first(), 422);
        }

        return $this->backToPage($token, 'confirme');
    }

    public function confirmPresence(string $token): RedirectResponse
    {
        $lead = $this->lead($token);
        $appointment = $lead->appointment;

        abort_unless($appointment?->status === AppointmentStatus::Confirmed, 404);

        $appointment->update(['customer_confirmed_at' => now()]);

        return $this->backToPage($token, 'presence');
    }

    public function reschedule(string $token, RequestReschedule $requestReschedule): RedirectResponse
    {
        $lead = $this->lead($token);

        abort_unless($lead->status === LeadStatus::Confirmed, 404);

        $requestReschedule->handle($lead);

        return $this->backToPage($token, 'deplacement');
    }

    /**
     * The client sees their page in the language they used on the form,
     * unless they picked another one with ?lang= (kept in forms as a hidden input).
     */
    private function lead(string $token): Lead
    {
        $lead = Lead::query()
            ->withoutGlobalScopes()
            ->where('public_token', $token)
            ->with(['company', 'customer', 'serviceType', 'slotProposals', 'appointment'])
            ->firstOrFail();

        if (! Locales::isSupported(request()->input('lang'))) {
            App::setLocale($lead->customer->preferredLocale());
        }

        return $lead;
    }

    private function backToPage(string $token, string $info): RedirectResponse
    {
        $language = request()->input('lang');

        return redirect()->route('tracking.show', array_filter([
            'token' => $token,
            'info' => $info,
            'lang' => Locales::isSupported($language) ? $language : null,
        ]));
    }

    private function page(Request $request, Lead $lead, ?string $error = null, int $status = 200): Response
    {
        return response(view('public.tracking', [
            'lead' => $lead,
            'company' => $lead->company,
            'isNew' => $request->boolean('nouveau'),
            'notice' => isset(self::NOTICES[$request->query('info')]) ? __(self::NOTICES[$request->query('info')]) : null,
            'error' => $error,
        ]), $status);
    }
}
