<?php

namespace App\Jobs;

use App\Enums\CallStatus;
use App\Models\Call;
use App\Models\Company;
use App\Notifications\MissedCallFollowUp;
use App\Notifications\MissedCallNoSms;
use App\Notifications\MissedCallTexted;
use App\Support\PhoneNumber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

/**
 * A call the artisan did not pick up was forwarded to their Rappelo number.
 * Text the caller a link to the form when we safely can, and tell the artisan.
 */
class HandleMissedCall implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Company $company,
        public ?string $from,
        public string $callSid,
    ) {}

    public function handle(): void
    {
        $call = Call::query()->withoutGlobalScopes()->firstOrCreate(
            ['provider_call_sid' => $this->callSid],
            [
                'company_id' => $this->company->id,
                'from_number' => PhoneNumber::normalize($this->from),
                'from_type' => PhoneNumber::type($this->from),
                'status' => CallStatus::Received,
            ],
        );

        if (! $call->wasRecentlyCreated || ! $this->company->isOperational()) {
            return;
        }

        $call->setRelation('company', $this->company);

        $canText = PhoneNumber::isBelgianMobile($call->from_number)
            && $this->company->canSendMessages()
            && ! $this->company->hasReachedDailySmsCap();

        if (! $canText) {
            $call->update(['status' => PhoneNumber::isBelgianMobile($call->from_number) ? CallStatus::Blocked : CallStatus::NotTexted]);
            $this->company->notify(new MissedCallNoSms($call));

            return;
        }

        if ($call->recentlyTexted(hours: 24)) {
            $call->update(['status' => CallStatus::AlreadyTexted]);

            return;
        }

        Notification::route('sms', $call->from_number)->notifyNow((new MissedCallFollowUp($call))->locale($this->company->preferredLocale()));
        $call->update(['status' => CallStatus::Texted, 'sms_sent_at' => now()]);

        $this->company->notify(new MissedCallTexted($call));
    }
}
