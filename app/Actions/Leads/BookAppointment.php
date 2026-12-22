<?php

namespace App\Actions\Leads;

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Lead;
use App\Notifications\AppointmentConfirmed;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookAppointment
{
    /**
     * The artisan and the client agreed on a time, usually by phone: no choice
     * to make, the client only receives the confirmation. A confirmed lead is
     * moved: its current appointment is cancelled.
     */
    public function handle(Lead $lead, CarbonImmutable $startsAt): Appointment
    {
        return DB::transaction(function () use ($lead, $startsAt): Appointment {
            // A client may confirm the same time at once: one waits for the other.
            $company = Company::query()->whereKey($lead->company_id)->lockForUpdate()->firstOrFail();
            $lead = Lead::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($lead->id);

            if (! $lead->status->isOpen()) {
                throw ValidationException::withMessages(['startsAt' => __('Cette demande est terminée. Il n\'y a plus rien à faire.')]);
            }

            $endsAt = $startsAt->addMinutes($lead->serviceType->duration_minutes ?? 60);

            if ($company->isBooked($startsAt, $endsAt, except: $lead)) {
                throw ValidationException::withMessages(['startsAt' => __('Vous avez déjà un rendez-vous à ce moment-là.')]);
            }

            $isMoved = $lead->status === LeadStatus::Confirmed;

            $lead->slotProposals()->whereNull('chosen_at')->delete();
            $lead->cancelAppointment();
            $lead->update(['status' => LeadStatus::Confirmed]);

            $appointment = Appointment::query()->create([
                'company_id' => $lead->company_id,
                'lead_id' => $lead->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => AppointmentStatus::Confirmed,
            ]);

            DB::afterCommit(fn () => $lead->customer->notify(new AppointmentConfirmed($appointment, $isMoved)));

            return $appointment;
        });
    }
}
