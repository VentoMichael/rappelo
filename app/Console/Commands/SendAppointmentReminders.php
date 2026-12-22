<?php

namespace App\Console\Commands;

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('appointments:send-reminders')]
#[Description('Remind clients of their appointment the day before')]
class SendAppointmentReminders extends Command
{
    /**
     * Appointments starting in the next 24 hours get one reminder, unless they
     * were booked less than a day ahead: the client just chose the slot.
     */
    public function handle(): int
    {
        $sent = 0;

        Appointment::query()
            ->withoutGlobalScopes()
            ->with(['company', 'lead.customer'])
            ->where('status', AppointmentStatus::Confirmed)
            ->whereNull('reminder_sent_at')
            ->whereHas('lead', fn (Builder $query): Builder => $query->withoutGlobalScopes()->where('status', LeadStatus::Confirmed))
            ->whereBetween('starts_at', [now()->addHours(2), now()->addDay()])
            ->lazyById()
            ->each(function (Appointment $appointment) use (&$sent): void {
                if (! $appointment->willBeReminded()) {
                    return;
                }

                $appointment->lead->customer->notify(new AppointmentReminder($appointment));
                $appointment->update(['reminder_sent_at' => now()]);
                $sent++;
            });

        $this->info("{$sent} rappel(s) envoyé(s).");

        return self::SUCCESS;
    }
}
