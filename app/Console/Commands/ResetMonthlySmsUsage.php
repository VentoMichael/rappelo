<?php

namespace App\Console\Commands;

use App\Models\Company;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('companies:reset-sms-usage')]
#[Description('Reset every artisan\'s monthly SMS counter')]
class ResetMonthlySmsUsage extends Command
{
    public function handle(): int
    {
        Company::query()->where('sms_used_this_month', '>', 0)->update(['sms_used_this_month' => 0]);

        return self::SUCCESS;
    }
}
