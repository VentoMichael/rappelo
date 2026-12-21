<?php

namespace App\Console\Commands;

use App\Models\Call;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\MessageLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('rappelo:purge-expired-data')]
#[Description('Delete calls, requests, photos and inactive clients older than the retention period (GDPR)')]
class PurgeExpiredData extends Command
{
    public function handle(): int
    {
        $cutoff = now()->subMonths(config('rappelo.retention_months'));

        $leads = 0;

        Lead::query()
            ->withoutGlobalScopes()
            ->with('photos')
            ->where('created_at', '<', $cutoff)
            ->lazyById()
            ->each(function (Lead $lead) use (&$leads): void {
                Storage::disk('local')->delete($lead->photos->pluck('path')->all());
                $lead->delete();
                $leads++;
            });

        $calls = Call::query()->withoutGlobalScopes()->where('created_at', '<', $cutoff)->delete();

        MessageLog::query()->withoutGlobalScopes()->where('created_at', '<', $cutoff)->update(['recipient' => 'supprimé', 'body' => '']);

        $customers = Customer::query()
            ->withoutGlobalScopes()
            ->where('updated_at', '<', $cutoff)
            ->whereDoesntHave('leads', fn ($query) => $query->withoutGlobalScopes())
            ->delete();

        $this->info("{$leads} demande(s), {$calls} appel(s) et {$customers} client(s) supprimés.");

        return self::SUCCESS;
    }
}
