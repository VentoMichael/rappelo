<?php

namespace App\Notifications\Billing;

use App\Models\User;
use App\Notifications\Messages\RappeloMail;
use App\Support\MagicLink;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Sent when Rappelo installs a new artisan from the admin.
 */
class WelcomeArtisan extends BillingMail
{
    public function toMail(object $notifiable): MailMessage
    {
        $link = $notifiable instanceof User ? MagicLink::forUser($notifiable) : route('login');

        return (new RappeloMail)
            ->tone('success')
            ->subject(__('Bienvenue sur Rappelo'))
            ->greeting(__('Bonjour,'))
            ->line(__('Votre espace Rappelo est prêt. Vos demandes et appels manqués arriveront ici, et par SMS sur votre GSM.'))
            ->action(__('Ouvrir mon espace'), $link)
            ->line(__('Ce lien vous connecte sans mot de passe pendant :hours heures. Ensuite, demandez un nouveau lien depuis la page de connexion.', ['hours' => config('rappelo.magic_link_hours')]))
            ->line(__('Votre formulaire : :url', ['url' => $this->company->publicUrl()]));
    }
}
