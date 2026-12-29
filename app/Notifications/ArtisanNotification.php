<?php

namespace App\Notifications;

use App\Support\PhoneNumber;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * A message to the artisan, on the channels they chose in their settings and
 * on every device where they turned notifications on.
 */
abstract class ArtisanNotification extends CompanyNotification
{
    protected function channels(object $notifiable): array
    {
        $company = $this->company();
        $hasPush = $company->canReceivePush();
        $wantsSms = $company->notify_via_sms && $company->hasVerifiedPhone();
        $smsWillLeave = $wantsSms && PhoneNumber::isBelgianMobile($company->phone) && $company->canSendSmsNow();

        // Never leave the artisan without news: the e-mail takes over when nothing else would arrive.
        $needsMail = $company->notify_via_mail || (! $smsWillLeave && ! $hasPush);

        return array_values(array_filter([
            $wantsSms ? 'sms' : null,
            $needsMail ? 'mail' : null,
            $hasPush ? WebPushChannel::class : null,
        ]));
    }

    /**
     * An urgent message stays on screen until the artisan acts on it, and is
     * delivered at once even when the phone is asleep.
     */
    protected function pushMessage(string $title, string $body, string $url, string $tag, bool $isUrgent = false): WebPushMessage
    {
        $message = (new WebPushMessage)
            ->title($title)
            ->body($body)
            ->icon('/icon-192.png')
            ->badge('/badge-96.png')
            ->tag($tag)
            ->renotify()
            ->data(['url' => $url])
            ->options(['TTL' => 86400, 'urgency' => $isUrgent ? 'high' : 'normal']);

        return $isUrgent ? $message->requireInteraction()->vibrate([200, 100, 200, 100, 200]) : $message;
    }
}
