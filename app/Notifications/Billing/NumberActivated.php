<?php

namespace App\Notifications\Billing;

use App\Notifications\Messages\RappeloMail;
use App\Support\PhoneNumber;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The artisan's Rappelo number works: one code to dial and missed calls arrive.
 */
class NumberActivated extends BillingMail
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new RappeloMail)
            ->tone('success')
            ->subject(__('Votre numéro Rappelo est activé'))
            ->greeting(__('Bonjour,'))
            ->line(__('Il ne reste qu\'une étape : renvoyer vos appels sans réponse vers votre numéro Rappelo. Composez ce code sur votre GSM, puis appuyez sur la touche d\'appel.'))
            ->dialCode((string) $this->company->forwardingCode())
            ->highlight(__('Votre numéro Rappelo : :number', ['number' => PhoneNumber::format($this->company->twilio_number)]))
            ->line(__('Pour arrêter le renvoi : ##61#.'))
            ->action(__('Terminer la mise en route'), route('app.start'));
    }
}
