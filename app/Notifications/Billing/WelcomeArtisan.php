<?php

namespace App\Notifications\Billing;

use App\Models\User;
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

        return (new MailMessage)
            ->subject('Bienvenue sur Rappelo')
            ->greeting('Bonjour,')
            ->line('Votre espace Rappelo est prêt. Vos demandes et appels manqués arriveront ici, et par SMS sur votre GSM.')
            ->action('Ouvrir mon espace', $link)
            ->line('Ce lien vous connecte sans mot de passe pendant '.config('rappelo.magic_link_hours').' heures. Ensuite, demandez un nouveau lien depuis la page de connexion.')
            ->line('Votre formulaire : '.$this->company->publicUrl());
    }
}
