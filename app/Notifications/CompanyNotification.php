<?php

namespace App\Notifications;

use App\Models\Call;
use App\Models\Company;
use App\Models\Lead;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Base for every message Rappelo sends on behalf of an artisan.
 * A suspended or cancelled artisan sends nothing at all.
 */
abstract class CompanyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * A provider that is down for a moment must not cost the artisan a request.
     */
    public int $tries = 3;

    /**
     * Seconds to wait before each new attempt.
     *
     * @var list<int>
     */
    public array $backoff = [30, 120];

    /**
     * The request or the call this message is about.
     */
    abstract public function origin(): Lead|Call;

    public function company(): Company
    {
        return $this->origin()->company;
    }

    /**
     * Whether this message comes from the artisan's own test, not from a client.
     */
    public function isTest(): bool
    {
        return $this->origin()->isTest();
    }

    /**
     * Channels used while the artisan is operational.
     *
     * @return list<string>
     */
    abstract protected function channels(object $notifiable): array;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if (! $this->company()->isOperational()) {
            return [];
        }

        return $this->channels($notifiable);
    }

    protected function sms(string $template, string $body): SmsMessage
    {
        $origin = $this->origin();

        return new SmsMessage($this->company(), $template, $body, $origin instanceof Lead ? $origin : null);
    }
}
