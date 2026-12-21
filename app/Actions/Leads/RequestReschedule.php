<?php

namespace App\Actions\Leads;

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Lead;
use App\Notifications\RescheduleRequested;

/**
 * The client asks to move the appointment from the tracking page.
 */
class RequestReschedule
{
    public function handle(Lead $lead): void
    {
        Appointment::query()
            ->withoutGlobalScopes()
            ->where('lead_id', $lead->id)
            ->where('status', AppointmentStatus::Confirmed)
            ->update(['status' => AppointmentStatus::Cancelled]);

        $lead->update(['status' => LeadStatus::New]);

        $lead->company->notify(new RescheduleRequested($lead));
    }
}
