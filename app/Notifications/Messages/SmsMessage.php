<?php

namespace App\Notifications\Messages;

use App\Models\Company;
use App\Models\Lead;

class SmsMessage
{
    public function __construct(
        public readonly Company $company,
        public readonly string $template,
        public readonly string $body,
        public readonly ?Lead $lead = null,
    ) {}
}
