<?php

namespace App\Notifications\Billing;

use Illuminate\Notifications\Messages\MailMessage;

class TrialEndingSoon extends BillingMail
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Rappelo : votre essai gratuit se termine dans 7 jours')
            ->greeting('Bonjour,')
            ->line('Votre essai gratuit de Rappelo se termine le '.$this->company->trial_ends_at?->translatedFormat('j F Y').'.')
            ->line('Pour continuer à recevoir vos demandes sans interruption, activez votre abonnement : '.config('rappelo.billing.monthly_price').' € HTVA par mois, sans engagement.')
            ->action('Activer mon abonnement', route('app.subscription'));
    }
}
