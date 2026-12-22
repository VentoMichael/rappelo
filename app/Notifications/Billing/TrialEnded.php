<?php

namespace App\Notifications\Billing;

use App\Notifications\Messages\RappeloMail;
use Illuminate\Notifications\Messages\MailMessage;

class TrialEnded extends BillingMail
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new RappeloMail)
            ->tone('warning')
            ->subject(__('Rappelo : votre essai gratuit est terminé'))
            ->greeting(__('Bonjour,'))
            ->line(__('Votre essai gratuit est terminé. Tout continue de fonctionner jusqu\'au :date.', ['date' => ($this->company->grace_ends_at ?? now()->addDays(config('rappelo.grace_days')))->translatedFormat('j F')]))
            ->line(__('Choisissez votre abonnement avant cette date pour que vos appels manqués continuent de recevoir une réponse.'))
            ->action(__('Activer mon abonnement'), route('app.subscription'));
    }
}
