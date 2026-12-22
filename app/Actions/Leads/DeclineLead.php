<?php

namespace App\Actions\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Notifications\LeadDeclined;
use Illuminate\Support\Facades\DB;

class DeclineLead
{
    public const DEFAULT_MESSAGE = 'Merci pour votre demande. Malheureusement, je ne peux pas m\'en occuper dans un délai raisonnable. Je vous conseille de contacter un autre professionnel. Bonne journée.';

    /**
     * The default message in the current language, to prefill the decline form.
     */
    public static function defaultMessage(): string
    {
        return __(self::DEFAULT_MESSAGE);
    }

    public function handle(Lead $lead, string $message): void
    {
        DB::transaction(function () use ($lead, $message): void {
            $lead->cancelAppointment();
            $lead->update([
                'status' => LeadStatus::Declined,
                'decline_message' => $message,
            ]);
        });

        $lead->customer->notify(new LeadDeclined($lead));
    }
}
