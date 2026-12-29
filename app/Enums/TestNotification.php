<?php

namespace App\Enums;

use App\Models\Company;

/**
 * Every message Rappelo sends, as offered on the "Tester Rappelo" page.
 * Missed calls are not listed: they are tested with a simulated call.
 */
enum TestNotification: string
{
    case NewLead = 'new_lead';
    case UrgentLead = 'urgent_lead';
    case UrgentReminder = 'urgent_reminder';
    case AppointmentBooked = 'appointment_booked';
    case RescheduleRequested = 'reschedule_requested';
    case CustomerCancelled = 'customer_cancelled';

    case LeadReceived = 'lead_received';
    case SlotsProposed = 'slots_proposed';
    case AppointmentConfirmed = 'appointment_confirmed';
    case AppointmentReminder = 'appointment_reminder';
    case AppointmentCancelled = 'appointment_cancelled';
    case LeadDeclined = 'lead_declined';

    case Welcome = 'welcome';
    case TrialEnding = 'trial_ending';
    case PaymentFailed = 'payment_failed';
    case SubscriptionCancelled = 'subscription_cancelled';
    case SubscriptionEnded = 'subscription_ended';

    public function label(): string
    {
        return match ($this) {
            self::NewLead => __('Nouvelle demande'),
            self::UrgentLead => __('Demande urgente'),
            self::UrgentReminder => __('Rappel d\'une urgence non ouverte'),
            self::AppointmentBooked => __('Le client a choisi son créneau'),
            self::RescheduleRequested => __('Le client veut déplacer le rendez-vous'),
            self::CustomerCancelled => __('Le client annule le rendez-vous'),
            self::LeadReceived => __('Demande bien reçue'),
            self::SlotsProposed => __('Créneaux proposés'),
            self::AppointmentConfirmed => __('Rendez-vous confirmé'),
            self::AppointmentReminder => __('Rappel de la veille'),
            self::AppointmentCancelled => __('Rendez-vous annulé'),
            self::LeadDeclined => __('Demande refusée'),
            self::Welcome => __('Bienvenue'),
            self::TrialEnding => __('Fin de l\'essai gratuit'),
            self::PaymentFailed => __('Paiement refusé'),
            self::SubscriptionCancelled => __('Abonnement résilié'),
            self::SubscriptionEnded => __('Abonnement terminé'),
        };
    }

    /**
     * @return list<self>
     */
    public static function forArtisan(Company $company): array
    {
        return array_values(array_filter(
            [self::NewLead, self::UrgentLead, self::UrgentReminder, self::AppointmentBooked, self::RescheduleRequested, self::CustomerCancelled],
            fn (self $type): bool => $company->accepts_urgent || ! $type->isUrgent(),
        ));
    }

    /**
     * @return list<self>
     */
    public static function forClient(): array
    {
        return [self::LeadReceived, self::SlotsProposed, self::AppointmentConfirmed, self::AppointmentReminder, self::AppointmentCancelled, self::LeadDeclined];
    }

    /**
     * E-mails about the artisan's own subscription. An alarming "payment
     * failed" test only makes sense while developing.
     *
     * @return list<self>
     */
    public static function forAccount(): array
    {
        return app()->isProduction()
            ? []
            : [self::Welcome, self::TrialEnding, self::PaymentFailed, self::SubscriptionCancelled, self::SubscriptionEnded];
    }

    public function isUrgent(): bool
    {
        return in_array($this, [self::UrgentLead, self::UrgentReminder], true);
    }

    /**
     * The state a request must be in for the links in the message to work.
     */
    public function leadStatus(): LeadStatus
    {
        return match ($this) {
            self::SlotsProposed => LeadStatus::SlotsProposed,
            self::AppointmentBooked, self::AppointmentConfirmed, self::AppointmentReminder => LeadStatus::Confirmed,
            self::LeadDeclined => LeadStatus::Declined,
            self::CustomerCancelled => LeadStatus::Cancelled,
            default => LeadStatus::New,
        };
    }

    public function needsAppointment(): bool
    {
        return in_array($this, [self::AppointmentBooked, self::AppointmentConfirmed, self::AppointmentReminder, self::AppointmentCancelled, self::CustomerCancelled], true);
    }
}
