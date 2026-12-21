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
            ->subject('Votre lien de connexion Rappelo')
            ->greeting('Bonjour,')
            ->line('Touchez le bouton ci-dessous pour ouvrir votre espace Rappelo.')
            ->action('Me connecter', MagicLink::forUser($notifiable))
            ->line('Ce lien est valable '.config('rappelo.magic_link_hours').' heures. Si vous n\'avez rien demandé, ignorez cet e-mail.');
    }
}
