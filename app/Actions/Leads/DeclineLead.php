<?php

namespace App\Actions\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Notifications\LeadDeclined;

class DeclineLead
{
    public const DEFAULT_MESSAGE = 'Merci pour votre demande. Malheureusement, je ne peux pas m\'en occuper dans un délai raisonnable. Je vous conseille de contacter un autre professionnel. Bonne journée.';

    public function handle(Lead $lead, string $message): void
    {
        $lead->update([
            'status' => LeadStatus::Declined,
            'decline_message' => $message,
        ]);

        $lead->customer->notify(new LeadDeclined($lead));
    }
}
