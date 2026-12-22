<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent by `rappelo:test-delivery` to check that real e-mails arrive.
 */
class TestDeliveryMessage extends Notification
{
    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Rappelo : e-mail de test'))
            ->greeting(__('Bonjour,'))
            ->line(__('Si vous lisez ceci, les e-mails de Rappelo arrivent bien.'))
            ->line(__('Envoyé le :date via :mailer.', ['date' => now()->translatedFormat('j F Y à H:i'), 'mailer' => config('mail.default')]));
    }
}
