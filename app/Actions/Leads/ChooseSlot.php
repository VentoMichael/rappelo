<?php

namespace App\Actions\Leads;

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Lead;
use App\Models\SlotProposal;
use App\Notifications\AppointmentBooked;
use App\Notifications\AppointmentConfirmed;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChooseSlot
{
    public function handle(Lead $lead, int $slotId): Appointment
    {
        $appointment = DB::transaction(function () use ($lead, $slotId): Appointment {
            // Two clients may confirm the same time at once: one waits for the other.
            Company::query()->whereKey($lead->company_id)->lockForUpdate()->firstOrFail();
            $lead = Lead::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($lead->id);

            if ($lead->status !== LeadStatus::SlotsProposed) {
                throw ValidationException::withMessages(['slot' => __('Ce rendez-vous a déjà été choisi ou n\'est plus disponible.')]);
            }

            /** @var SlotProposal|null $slot */
            $slot = $lead->slotProposals()->whereKey($slotId)->whereNull('chosen_at')->first();

            if ($slot === null || $slot->starts_at->isPast()) {
                throw ValidationException::withMessages(['slot' => __('Ce créneau n\'est plus disponible.')]);
            }

            if ($lead->isSlotTaken($slot)) {
                throw ValidationException::withMessages(['slot' => __('Ce créneau vient d\'être pris par un autre client.')]);
            }

            $slot->update(['chosen_at' => now()]);
            $lead->update(['status' => LeadStatus::Confirmed]);

            return Appointment::query()->create([
                'company_id' => $lead->company_id,
                'lead_id' => $lead->id,
                'starts_at' => $slot->starts_at,
                'ends_at' => $slot->ends_at,
                'status' => AppointmentStatus::Confirmed,
            ]);
        });

        $lead->customer->notify(new AppointmentConfirmed($appointment));
        $lead->company->notify(new AppointmentBooked($appointment));

        return $appointment;
    }
}
