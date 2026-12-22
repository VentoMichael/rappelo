<?php

namespace App\Actions\Testing;

use App\Jobs\HandleMissedCall;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Company;
use Illuminate\Support\Str;

class SimulateMissedCall
{
    /**
     * Plays the same job as a real forwarded call. A null number is a hidden one.
     */
    public function handle(Company $company, ?string $from): void
    {
        HandleMissedCall::dispatch($company, $from, Call::TEST_PREFIX.Str::uuid());
        AuditLog::record('company.missed_call_simulated', $company);
    }
}
