<?php

namespace App\Http\Controllers;

use App\Actions\Leads\CancelByCustomer;
use App\Actions\Leads\ChooseSlot;
use App\Actions\Leads\RequestReschedule;
use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Support\CalendarEvent;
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
        'confirme' => 'Votre rendez-vous est confirmé.',
        'presence' => 'Merci, votre présence est confirmée.',
        'deplacement' => 'C\'est noté : l\'artisan va vous proposer de nouveaux créneaux.',
        'annulation' => 'Votre rendez-vous est annulé, l\'artisan est prévenu.',
    ];

    public function show(Request $request, string $token): Response
    {
        return $this->page($request, $this->lead($token));
    }

    public function chooseSlot(Request $request, string $token, ChooseSlot $chooseSlot): Response|RedirectResponse
    {
        $lead = $this->lead($token);
        $slotId = (int) $request->input('slot');

        if (! $lead->company->isOperational()) {
            return $this->closed($request, $lead);
        }

        // A double tap: the first one already booked this time.
        if ($lead->status === LeadStatus::Confirmed && $lead->slotProposals->find($slotId)?->chosen_at !== null) {
            return $this->backToPage($token, 'confirme');
        }

        try {
            $chooseSlot->handle($lead, $slotId);
        } catch (ValidationException $exception) {
            return $this->page($request, $lead->fresh(), $exception->validator->errors()->first(), 422);
        }

        return $this->backToPage($token, 'confirme');
    }

    public function confirmPresence(string $token): RedirectResponse
    {
        $lead = $this->lead($token);
        $appointment = $lead->appointment;

        if ($appointment?->status !== AppointmentStatus::Confirmed) {
            return $this->backToPage($token);
        }

        $appointment->update(['customer_confirmed_at' => now()]);

        return $this->backToPage($token, 'presence');
    }

    public function reschedule(Request $request, string $token, RequestReschedule $requestReschedule): Response|RedirectResponse
    {
        $lead = $this->lead($token);

        if (! $lead->company->isOperational()) {
            return $this->closed($request, $lead);
        }

        if (! $lead->canBeRescheduled()) {
            return $this->backToPage($token);
        }

        $requestReschedule->handle($lead);

        return $this->backToPage($token, 'deplacement');
    }

    public function cancel(Request $request, string $token, CancelByCustomer $cancelByCustomer): Response|RedirectResponse
    {
        $lead = $this->lead($token);

        if (! $lead->company->isOperational()) {
            return $this->closed($request, $lead);
        }

        if (! $lead->hasUpcomingAppointment()) {
            return $this->backToPage($token);
        }

        $cancelByCustomer->handle($lead);

        return $this->backToPage($token, 'annulation');
    }

    public function calendar(string $token): Response
    {
        $lead = $this->lead($token);

        abort_unless($lead->hasUpcomingAppointment() && $lead->appointment !== null, 404);

        return response((new CalendarEvent($lead->appointment))->toIcs(), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="rendez-vous.ics"',
        ]);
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

    private function backToPage(string $token, ?string $info = null): RedirectResponse
    {
        $language = request()->input('lang');

        return redirect()->route('tracking.show', array_filter([
            'token' => $token,
            'info' => $info,
            'lang' => Locales::isSupported($language) ? $language : null,
        ]));
    }

    /**
     * The artisan's service is paused: nobody would be told, so nothing is booked.
     */
    private function closed(Request $request, Lead $lead): Response
    {
        return $this->page($request, $lead, __('Ce service est en pause. Appelez directement le :phone.', ['phone' => $lead->company->formattedPhone()]), 422);
    }

    private function page(Request $request, Lead $lead, ?string $error = null, int $status = 200): Response
    {
        $info = $request->string('info')->toString();

        return response(view('public.tracking', [
            'lead' => $lead,
            'company' => $lead->company,
            'alternatives' => $lead->status === LeadStatus::Declined ? $lead->company->alternativesFor($lead) : collect(),
            'isNew' => $request->boolean('nouveau'),
            'notice' => isset(self::NOTICES[$info]) ? __(self::NOTICES[$info]) : null,
            'announcesReminder' => $info === 'confirme' && $lead->appointment?->willBeReminded(),
            'error' => $error,
        ]), $status);
    }
}
