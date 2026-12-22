<?php

namespace App\Notifications\Billing;

use App\Notifications\Messages\RappeloMail;
use Illuminate\Notifications\Messages\MailMessage;

class ServicePaused extends BillingMail
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new RappeloMail)
            ->tone('danger')
            ->subject(__('Rappelo : votre service est en pause'))
            ->greeting(__('Bonjour,'))
            ->line(__('Sans abonnement réglé, Rappelo est en pause : vos appels manqués ne reçoivent plus de SMS, et votre formulaire donne seulement votre numéro.'))
            ->line(__('Vos données sont conservées. Tout redémarre dès que votre abonnement est réglé.'))
            ->action(__('Réactiver Rappelo'), route('app.subscription'))
            ->line(__('Vous arrêtez ? Pensez à retirer le renvoi d\'appel de votre GSM : composez ##61# puis appuyez sur Appeler.'));
    }
}
