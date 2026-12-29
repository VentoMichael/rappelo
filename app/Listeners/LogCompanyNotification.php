<?php

namespace App\Listeners;

use App\Enums\MessageStatus;
use App\Models\Lead;
use App\Models\MessageLog;
use App\Notifications\Billing\BillingMail;
use App\Notifications\CompanyNotification;
use App\Notifications\Messages\RappeloMail;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;
use Minishlink\WebPush\MessageSentReport;
use NotificationChannels\WebPush\WebPushChannel;
use Throwable;

/**
 * Keeps a readable copy of the e-mails and push notifications next to the
 * SMS (logged by the SMS channel), so every message can be checked in one place.
 */
class LogCompanyNotification
{
    public function handle(NotificationSent|NotificationFailed $event): void
    {
        $notification = $event->notification;

        if (! $notification instanceof CompanyNotification && ! $notification instanceof BillingMail) {
            return;
        }

        $message = match ($event->channel) {
            'mail' => $this->mail($event),
            WebPushChannel::class => $this->push($event),
            default => null,
        };

        if ($message === null) {
            return;
        }

        $isCompanyNotification = $notification instanceof CompanyNotification;
        $origin = $isCompanyNotification ? $notification->origin() : null;

        MessageLog::query()->create([
            'company_id' => $isCompanyNotification ? $notification->company()->id : $notification->company->id,
            'lead_id' => $origin instanceof Lead ? $origin->id : null,
            'template' => $this->template($event),
            'error' => $this->error($event),
            'is_test' => $isCompanyNotification ? $notification->isTest() : $notification->isTest,
            ...$message,
        ]);
    }

    private function error(NotificationSent|NotificationFailed $event): ?string
    {
        if ($event instanceof NotificationFailed) {
            $exception = $event->data['exception'] ?? null;

            return $exception instanceof Throwable ? $exception->getMessage() : null;
        }

        $refused = collect(is_array($event->response) ? $event->response : [])
            ->first(fn (mixed $report): bool => $report instanceof MessageSentReport && ! $report->isSuccess());

        return $refused?->getReason();
    }

    /**
     * The same name as the SMS version of the message, when there is one.
     */
    private function template(NotificationSent|NotificationFailed $event): string
    {
        return method_exists($event->notification, 'toSms')
            ? $event->notification->toSms($event->notifiable)->template
            : 'billing_'.Str::snake(class_basename($event->notification));
    }

    /**
     * @return array{channel: string, recipient: string, body: string, status: MessageStatus}|null
     */
    private function mail(NotificationSent|NotificationFailed $event): ?array
    {
        $recipient = $event->notifiable->routeNotificationFor('mail', $event->notification);
        $mail = method_exists($event->notification, 'toMail') ? $event->notification->toMail($event->notifiable) : null;

        if (blank($recipient) || ! $mail instanceof MailMessage) {
            return null;
        }

        $lines = [
            $mail->subject,
            ...$mail->introLines,
            ...($mail instanceof RappeloMail ? $mail->highlightedLines() : []),
            $mail->actionUrl ? "{$mail->actionText} : {$mail->actionUrl}" : null,
            ...$mail->outroLines,
        ];

        return [
            'channel' => 'mail',
            'recipient' => is_array($recipient) ? implode(', ', array_map(fn (int|string $key, string $value): string => is_int($key) ? $value : $key, array_keys($recipient), $recipient)) : (string) $recipient,
            'body' => implode("\n", array_filter([
                ...array_map(fn (mixed $line): string => str_replace('**', '', (string) $line), $lines),
                $mail instanceof RappeloMail ? $mail->codeToDial() : null,
            ], filled(...))),
            'status' => $event instanceof NotificationSent ? MessageStatus::Sent : MessageStatus::Failed,
        ];
    }

    /**
     * @return array{channel: string, recipient: string, body: string, status: MessageStatus}|null
     */
    private function push(NotificationSent|NotificationFailed $event): ?array
    {
        $reports = collect($event instanceof NotificationSent && is_array($event->response) ? $event->response : []);

        if ($event instanceof NotificationSent && $reports->isEmpty()) {
            return null;
        }

        $message = method_exists($event->notification, 'toWebPush') ? $event->notification->toWebPush($event->notifiable)->toArray() : [];
        $delivered = $reports->filter(fn (MessageSentReport $report): bool => $report->isSuccess())->count();

        return [
            'channel' => 'push',
            'recipient' => trans_choice(':count appareil|:count appareils', $delivered ?: $reports->count(), ['count' => $delivered ?: $reports->count()]),
            'body' => implode("\n", array_filter([$message['title'] ?? null, $message['body'] ?? null, $message['data']['url'] ?? null])),
            'status' => $delivered > 0 ? MessageStatus::Sent : MessageStatus::Failed,
        ];
    }
}
