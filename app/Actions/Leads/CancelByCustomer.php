<?php

namespace App\Actions\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Notifications\CustomerCancelled;

/**
 * From the tracking page, the client gives up their appointment for good:
 * the time is free again and the artisan has nothing left to do.
 */
class CancelByCustomer
{
    public function handle(Lead $lead): void
    {
        $appointment = $lead->appointment;

        if ($appointment === null) {
            return;
        }

        $lead->cancelAppointment();
        $lead->update(['status' => LeadStatus::Cancelled]);

        $lead->company->notify(new CustomerCancelled($appointment));
    }
}
