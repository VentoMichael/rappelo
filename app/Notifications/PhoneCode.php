<?php

namespace App\Notifications;

use App\Models\Company;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

/**
 * The code that proves an artisan holds the phone they signed up with. Sent at
 * once, never queued: the artisan is waiting for it.
 */
class PhoneCode extends Notification
{
    public const TEMPLATE = 'artisan_phone_code';

    public function __construct(public Company $company, #[SensitiveParameter] private readonly string $code) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['sms'];
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage(
            $this->company,
            self::TEMPLATE,
            __('Rappelo : votre code est :code. Valable 10 minutes. Ne le donnez à personne.', ['code' => $this->code]),
            isVerification: true,
        );
    }
}
