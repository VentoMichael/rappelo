<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\MagicLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Passwordless sign-in link requested from the login page.
 */
class LoginLink extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Votre lien de connexion Rappelo'))
            ->greeting(__('Bonjour,'))
            ->line(__('Touchez le bouton ci-dessous pour ouvrir votre espace Rappelo.'))
            ->action(__('Me connecter'), MagicLink::forUser($notifiable))
            ->line(__('Ce lien est valable :hours heures. Si vous n\'avez rien demandé, ignorez cet e-mail.', ['hours' => config('rappelo.magic_link_hours')]));
    }
}
