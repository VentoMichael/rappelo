<?php

namespace App\Jobs;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Notifications\ArtisanNewLead;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Urgent leads are notified again until the artisan opens them.
 */
class RemindArtisanOfUrgentLead implements ShouldQueue
{
    use Queueable;

    public function __construct(public Lead $lead, public int $attempt) {}

    public function handle(): void
    {
        $lead = $this->lead->fresh();

        if ($lead === null || $lead->opened_at !== null || $lead->status !== LeadStatus::New) {
            return;
        }

        $lead->company->notify(new ArtisanNewLead($lead, isReminder: true));

        if ($this->attempt < config('rappelo.urgent_reminder_attempts')) {
            self::dispatch($lead, $this->attempt + 1)
                ->delay(now()->addMinutes(config('rappelo.urgent_reminder_minutes')));
        }
    }
}
