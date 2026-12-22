<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Sent when someone presses "Envoyer un test" after turning on notifications.
 */
class TestPushMessage extends Notification
{
    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        return (new WebPushMessage)
            ->title(__('Les notifications fonctionnent'))
            ->body(__('Vos nouvelles demandes arriveront ici, même quand Rappelo est fermé.'))
            ->icon('/icon-192.png')
            ->badge('/badge-96.png')
            ->tag('test')
            ->renotify()
            ->data(['url' => route('app.leads')])
            ->options(['TTL' => 300, 'urgency' => 'high']);
    }
}
