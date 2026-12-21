<?php

namespace App\Actions\Leads;

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Lead;
use App\Notifications\SlotsProposed;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ProposeSlots
{
    /**
     * Replace the open proposals with new ones. Proposing again on a confirmed
     * lead moves the appointment: the current one is cancelled.
     *
     * @param  list<CarbonImmutable>  $startTimes
     */
    public function handle(Lead $lead, array $startTimes): void
    {
        $duration = $lead->serviceType->duration_minutes ?? 60;

        DB::transaction(function () use ($lead, $startTimes, $duration): void {
            $lead->slotProposals()->whereNull('chosen_at')->delete();

            Appointment::query()
                ->withoutGlobalScopes()
                ->where('lead_id', $lead->id)
                ->where('status', AppointmentStatus::Confirmed)
                ->update(['status' => AppointmentStatus::Cancelled]);

            foreach ($startTimes as $startsAt) {
                $lead->slotProposals()->create([
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes($duration),
                ]);
            }

            $lead->update(['status' => LeadStatus::SlotsProposed]);
        });

        $lead->customer->notify(new SlotsProposed($lead->fresh()));
    }
}
