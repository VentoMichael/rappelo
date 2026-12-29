<?php

namespace App\Actions\Testing;

use App\Actions\Leads\DeclineLead;
use App\Enums\AppointmentStatus;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\TestNotification;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Notifications\AppointmentBooked;
use App\Notifications\AppointmentCancelled;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\AppointmentReminder;
use App\Notifications\ArtisanNewLead;
use App\Notifications\Billing\PaymentFailed;
use App\Notifications\Billing\SubscriptionCancelled;
use App\Notifications\Billing\SubscriptionEnded;
use App\Notifications\Billing\TrialEndingSoon;
use App\Notifications\Billing\WelcomeArtisan;
use App\Notifications\CustomerCancelled;
use App\Notifications\LeadDeclined;
use App\Notifications\LeadReceived;
use App\Notifications\RescheduleRequested;
use App\Notifications\SlotsProposed;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Sends one message on demand. A single test request is reused and put in the
 * state the message talks about, so the links in the message really work.
 */
class SendTestNotification
{
    public function handle(Company $company, TestNotification $type, ?string $phone, ?string $email): void
    {
        $accountMail = match ($type) {
            TestNotification::Welcome => new WelcomeArtisan($company),
            TestNotification::TrialEnding => new TrialEndingSoon($company),
            TestNotification::PaymentFailed => new PaymentFailed($company),
            TestNotification::SubscriptionCancelled => new SubscriptionCancelled($company),
            TestNotification::SubscriptionEnded => new SubscriptionEnded($company),
            default => null,
        };

        if ($accountMail !== null) {
            $accountMail->isTest = true;
            $company->notify($accountMail);

            return;
        }

        $lead = $this->prepareLead($company, $type, $phone, $email);

        match ($type) {
            TestNotification::NewLead, TestNotification::UrgentLead => $company->notify(new ArtisanNewLead($lead)),
            TestNotification::UrgentReminder => $company->notify(new ArtisanNewLead($lead, isReminder: true)),
            TestNotification::RescheduleRequested => $company->notify(new RescheduleRequested($lead)),
            TestNotification::CustomerCancelled => $company->notify(new CustomerCancelled($this->appointment($lead))),
            TestNotification::AppointmentBooked => $company->notify(new AppointmentBooked($this->appointment($lead))),
            TestNotification::LeadReceived => $lead->customer->notify(new LeadReceived($lead)),
            TestNotification::SlotsProposed => $lead->customer->notify(new SlotsProposed($lead)),
            TestNotification::AppointmentConfirmed => $lead->customer->notify(new AppointmentConfirmed($this->appointment($lead))),
            TestNotification::AppointmentReminder => $lead->customer->notify(new AppointmentReminder($this->appointment($lead))),
            TestNotification::AppointmentCancelled => $lead->customer->notify(new AppointmentCancelled($this->appointment($lead))),
            TestNotification::LeadDeclined => $lead->customer->notify(new LeadDeclined($lead)),
        };
    }

    private function appointment(Lead $lead): Appointment
    {
        return Appointment::query()->withoutGlobalScopes()->where('lead_id', $lead->id)->sole();
    }

    private function prepareLead(Company $company, TestNotification $type, ?string $phone, ?string $email): Lead
    {
        return DB::transaction(function () use ($company, $type, $phone, $email): Lead {
            $customer = Customer::query()->withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $company->id, ...($phone !== null ? ['phone' => $phone] : ['email' => $email])],
                ['name' => __('Client d\'essai'), 'postcode' => SendTestLead::postcode($company), 'first_seen_at' => now()],
            );

            $lead = Lead::query()->withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('customer_id', $customer->id)
                ->where('source', LeadSource::Test)
                ->latest('id')
                ->firstOrNew();

            $lead->fill([
                'company_id' => $company->id,
                'customer_id' => $customer->id,
                'service_type_id' => SendTestLead::serviceType($company, $type->isUrgent())?->id,
                'is_urgent' => $type->isUrgent(),
                'description' => SendTestLead::description($type->isUrgent()),
                'source' => LeadSource::Test,
                'status' => $type->leadStatus(),
                'decline_message' => $type === TestNotification::LeadDeclined ? DeclineLead::defaultMessage() : null,
                'consent_at' => now(),
            ])->save();

            $this->prepareSlots($company, $lead, $type);

            return $lead->fresh(['customer', 'slotProposals', 'serviceType']) ?? $lead;
        });
    }

    private function prepareSlots(Company $company, Lead $lead, TestNotification $type): void
    {
        $lead->slotProposals()->delete();
        Appointment::query()->withoutGlobalScopes()->where('lead_id', $lead->id)->delete();

        $duration = $lead->serviceType->duration_minutes ?? 60;
        $startTimes = $company->suggestedSlots($duration, 3, CarbonImmutable::tomorrow()) ?: [CarbonImmutable::tomorrow()->setTime(9, 0)];

        if ($lead->status === LeadStatus::SlotsProposed) {
            foreach ($startTimes as $startsAt) {
                $lead->slotProposals()->create(['starts_at' => $startsAt, 'ends_at' => $startsAt->addMinutes($duration)]);
            }
        }

        if ($type->needsAppointment()) {
            Appointment::query()->create([
                'company_id' => $company->id,
                'lead_id' => $lead->id,
                'starts_at' => $startTimes[0],
                'ends_at' => $startTimes[0]->addMinutes($duration),
                'status' => in_array($type, [TestNotification::AppointmentCancelled, TestNotification::CustomerCancelled], true) ? AppointmentStatus::Cancelled : AppointmentStatus::Confirmed,
                'reminder_sent_at' => $type === TestNotification::AppointmentReminder ? now() : null,
            ]);
        }
    }
}
