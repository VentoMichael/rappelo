<?php

namespace App\Notifications\Billing;

use App\Notifications\Messages\RappeloMail;
use App\Services\Billing\Pricing;
use Illuminate\Notifications\Messages\MailMessage;

class TrialEndingSoon extends BillingMail
{
    public function toMail(object $notifiable): MailMessage
    {
        return (new RappeloMail)
            ->tone('warning')
            ->subject(__('Rappelo : votre essai gratuit se termine dans 7 jours'))
            ->greeting(__('Bonjour,'))
            ->line(__('Votre essai gratuit de Rappelo se termine le :date.', ['date' => ($this->company->trial_ends_at ?? now()->addDays(7))->translatedFormat('j F Y')]))
            ->line($this->priceLine(app(Pricing::class)))
            ->action(__('Activer mon abonnement'), route('app.subscription'));
    }

    private function priceLine(Pricing $pricing): string
    {
        $monthly = $pricing->monthly();
        $yearly = $pricing->yearly();

        if ($yearly === null) {
            return __('Pour continuer à recevoir vos demandes sans interruption, activez votre abonnement : :price HTVA par mois, sans engagement.', ['price' => $monthly->formattedAmount()]);
        }

        return __('Pour continuer à recevoir vos demandes sans interruption, activez votre abonnement : :monthly HTVA par mois sans engagement, ou :yearly HTVA par an.', [
            'monthly' => $monthly->formattedAmount(),
            'yearly' => $yearly->formattedAmount(),
        ]);
    }
}
