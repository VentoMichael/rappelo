<?php

namespace App\Notifications\Channels;

use App\Enums\MessageStatus;
use App\Models\MessageLog;
use App\Notifications\CompanyNotification;
use App\Notifications\Messages\SmsMessage;
use App\Services\Sms\SmsFailed;
use App\Services\Sms\SmsGateway;
use App\Support\PhoneNumber;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Sends notifications by SMS. Every SMS goes through here, so the guards
 * (kill switch, artisan status, monthly quota, daily cap, Belgian mobiles
 * only) are applied in one place and every attempt is logged with its cost.
 */
class SmsChannel
{
    public function __construct(private readonly SmsGateway $gateway) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toSms') || ! method_exists($notifiable, 'routeNotificationFor')) {
            return;
        }

        $message = $notification->toSms($notifiable);

        if (! $message instanceof SmsMessage) {
            return;
        }

        $company = $message->company;
        $to = PhoneNumber::normalize($notifiable->routeNotificationFor('sms', $notification));

        if ($to === null) {
            return;
        }

        $log = fn (MessageStatus $status, ?string $providerId = null, ?string $error = null): MessageLog => MessageLog::query()->create([
            'company_id' => $company->id,
            'lead_id' => $message->lead?->id,
            'channel' => 'sms',
            'recipient' => $to,
            'template' => $message->template,
            'body' => $message->loggedBody(),
            'provider_id' => $providerId,
            'status' => $status,
            'error' => $error,
            'is_test' => $notification instanceof CompanyNotification && $notification->isTest(),
            'cost' => $status === MessageStatus::Sent ? config('rappelo.sms_cost') * $message->parts() : null,
        ]);

        $mayLeave = $message->isVerification ? $company->canSendVerificationSms() : $company->canSendSmsNow();

        if (! PhoneNumber::isBelgianMobile($to) || ! $mayLeave) {
            $log(MessageStatus::Blocked);

            return;
        }

        try {
            $providerId = $this->gateway->send($company->smsSender(), $to, $message->body);
        } catch (SmsFailed $exception) {
            Log::warning($exception->getMessage(), ['company_id' => $company->id, 'template' => $message->template]);
            $log(MessageStatus::Failed, error: $exception->getMessage());

            throw $exception;
        }

        $log(MessageStatus::Sent, $providerId);
        $company->increment('sms_used_this_month');
    }
}
