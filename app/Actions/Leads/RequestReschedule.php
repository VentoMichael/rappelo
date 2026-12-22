<?php

namespace App\Actions\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Notifications\RescheduleRequested;

/**
 * From the tracking page, the client asks to move the appointment, or for other
 * times when none of the proposed ones is left.
 */
class RequestReschedule
{
    public function handle(Lead $lead): void
    {
        $isOutOfSlots = $lead->status === LeadStatus::SlotsProposed;

        $lead->cancelAppointment();
        $lead->update(['status' => LeadStatus::New]);

        $lead->company->notify(new RescheduleRequested($lead, $isOutOfSlots));
    }
}
