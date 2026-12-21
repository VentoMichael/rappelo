<?php

namespace App\Notifications\Billing;

use Illuminate\Notifications\Messages\MailMessage;

class PaymentFailed extends BillingMail
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Rappelo : le paiement de votre abonnement a échoué')
            ->greeting('Bonjour,')
            ->line('Le dernier paiement de votre abonnement Rappelo n\'est pas passé.')
            ->line('Tout continue de fonctionner jusqu\'au '.$this->company->grace_ends_at?->translatedFormat('j F').'. Après cette date, les SMS et les e-mails à vos clients seront mis en pause.')
            ->action('Mettre à jour mon moyen de paiement', route('app.subscription'));
    }
}
