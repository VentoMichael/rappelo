<?php

namespace App\Notifications\Billing;

use App\Notifications\Messages\RappeloMail;
use Illuminate\Notifications\Messages\MailMessage;

class PaymentFailed extends BillingMail
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new RappeloMail)
            ->tone('danger')
            ->subject(__('Rappelo : le paiement de votre abonnement a échoué'))
            ->greeting(__('Bonjour,'))
            ->line(__('Le dernier paiement de votre abonnement Rappelo n\'est pas passé.'))
            ->line(__('Tout continue de fonctionner jusqu\'au :date. Après cette date, les SMS et les e-mails à vos clients seront mis en pause.', ['date' => ($this->company->grace_ends_at ?? now()->addDays(config('rappelo.grace_days')))->translatedFormat('j F')]))
            ->action(__('Mettre à jour mon moyen de paiement'), route('app.subscription'));
    }
}
