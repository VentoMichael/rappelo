<?php

namespace App\Notifications\Billing;

use App\Notifications\Messages\RappeloMail;
use Illuminate\Notifications\Messages\MailMessage;

class SubscriptionEnded extends BillingMail
{
    public function toMail(object $notifiable): MailMessage
    {
        $days = config('rappelo.cancelled_retention_days');

        return (new RappeloMail)
            ->tone('warning')
            ->subject(__('Rappelo : votre abonnement est terminé'))
            ->greeting(__('Bonjour,'))
            ->line(__('Votre abonnement Rappelo est terminé. Votre message vocal et votre formulaire donnent désormais seulement votre numéro.'))
            ->line(__('**Pensez à retirer le renvoi d\'appel de votre GSM** : composez ##61# puis appuyez sur Appeler.'))
            ->line(__('Vos données restent disponibles :days jours : vous pouvez encore les exporter ou vous réabonner. Ensuite, elles seront supprimées (vos factures sont conservées).', ['days' => $days]))
            ->action(__('Exporter ou me réabonner'), route('app.subscription'));
    }
}
