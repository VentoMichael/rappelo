<?php

namespace App\Actions\Leads;

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Notifications\AppointmentCancelled;

/**
 * The artisan cancels: the client is told, and the lead goes back to "to handle".
 */
class CancelAppointment
{
    public function handle(Appointment $appointment): void
    {
        $appointment->update(['status' => AppointmentStatus::Cancelled]);
        $appointment->lead->update(['status' => LeadStatus::New]);

        $appointment->lead->customer->notify(new AppointmentCancelled($appointment));
    }
}
