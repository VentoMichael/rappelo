<?php

namespace App\Notifications\Billing;

use Illuminate\Notifications\Messages\MailMessage;

class SubscriptionCancelled extends BillingMail
{
    public function toMail(object $notifiable): MailMessage
    {
        $endsAt = $this->company->subscription('default')?->ends_at;

        return (new MailMessage)
            ->subject(__('Rappelo : votre résiliation est enregistrée'))
            ->greeting(__('Bonjour,'))
            ->line($endsAt
                ? __('Votre abonnement s\'arrêtera le :date, sans prélèvement suivant. D\'ici là, tout fonctionne normalement.', ['date' => $endsAt->translatedFormat('j F Y')])
                : __('Votre abonnement s\'arrêtera à la fin de la période payée, sans prélèvement suivant. D\'ici là, tout fonctionne normalement.'))
            ->line(__('Vous pouvez exporter vos clients et vos demandes à tout moment :'))
            ->action(__('Exporter mes données'), route('app.subscription'))
            ->line(__('Vous changez d\'avis ? Vous pouvez reprendre votre abonnement depuis la page Abonnement.'));
    }
}
