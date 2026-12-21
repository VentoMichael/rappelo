<?php

namespace App\Notifications\Billing;

use Illuminate\Notifications\Messages\MailMessage;

class SubscriptionCancelled extends BillingMail
{
    public function toMail(object $notifiable): MailMessage
    {
        $endsAt = $this->company->subscription('default')?->ends_at;

        return (new MailMessage)
            ->subject('Rappelo : votre résiliation est enregistrée')
            ->greeting('Bonjour,')
            ->line('Votre abonnement s\'arrêtera'.($endsAt ? ' le '.$endsAt->translatedFormat('j F Y') : ' à la fin de la période payée').', sans prélèvement suivant. D\'ici là, tout fonctionne normalement.')
            ->line('Vous pouvez exporter vos clients et vos demandes à tout moment :')
            ->action('Exporter mes données', route('app.subscription'))
            ->line('Vous changez d\'avis ? Vous pouvez reprendre votre abonnement depuis la page Abonnement.');
    }
}
