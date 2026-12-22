<?php

namespace App\Actions\Testing;

use App\Enums\LeadSource;
use App\Models\Call;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\MessageLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Removes what the artisan's tests left behind: simulated calls, test
 * requests, their messages and the clients that only existed for them.
 */
class DeleteTestData
{
    public function handle(Company $company): void
    {
        $photoPaths = DB::transaction(function () use ($company): array {
            $testCalls = Call::query()->withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->whereLike('provider_call_sid', Call::TEST_PREFIX.'%');

            $leads = Lead::query()->withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where(fn ($query) => $query->where('source', LeadSource::Test)->orWhereIn('call_id', (clone $testCalls)->select('id')))
                ->with('photos')
                ->get();

            $this->deleteMessages($company);
            Lead::query()->withoutGlobalScopes()->whereKey($leads->modelKeys())->delete();
            $testCalls->delete();

            // A client first seen before the test is a real one, even without any request left.
            foreach ($leads->groupBy('customer_id') as $customerId => $customerLeads) {
                Customer::query()->withoutGlobalScopes()
                    ->whereKey($customerId)
                    ->where('first_seen_at', '>=', $customerLeads->min('created_at')->subMinute())
                    ->whereDoesntHave('leads', fn ($query) => $query->withoutGlobalScopes())
                    ->delete();
            }

            return $leads->flatMap->photos->pluck('path')->all();
        });

        Storage::disk('local')->delete($photoPaths);
    }

    /**
     * SMS that were really sent stay: they cost money and count in the quota.
     * Simulated ones ("log-" ids) are removed and given back.
     */
    private function deleteMessages(Company $company): void
    {
        $testMessages = fn () => MessageLog::query()->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('is_test', true);

        $simulatedSms = $testMessages()->where('channel', 'sms')->whereLike('provider_id', 'log-%')->delete();

        $testMessages()->where(fn ($query) => $query->where('channel', '!=', 'sms')->orWhereNull('provider_id'))->delete();

        $company->refresh()->update(['sms_used_this_month' => max(0, $company->sms_used_this_month - $simulatedSms)]);
    }
}
