<?php

namespace App\Console\Commands;

use App\Enums\MessageStatus;
use App\Models\Company;
use App\Models\MessageLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Counts this month's SMS again from the journal rather than setting zero, so
 * it can run every night: if the server was off on the 1st, no artisan stays
 * blocked for the whole month.
 */
#[Signature('companies:reset-sms-usage')]
#[Description('Recount the SMS every artisan sent this month (zero on the 1st)')]
class ResetMonthlySmsUsage extends Command
{
    public function handle(): int
    {
        Company::query()->where('sms_used_this_month', '>', 0)->update([
            'sms_used_this_month' => MessageLog::query()
                ->withoutGlobalScopes()
                ->selectRaw('count(*)')
                ->whereColumn('message_logs.company_id', 'companies.id')
                ->where('channel', 'sms')
                ->where('message_logs.status', MessageStatus::Sent)
                ->where('message_logs.created_at', '>=', now()->startOfMonth()),
        ]);

        return self::SUCCESS;
    }
}
