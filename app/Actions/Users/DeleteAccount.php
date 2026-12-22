<?php

namespace App\Actions\Users;

use App\Enums\CompanyStatus;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Billing\BillingFailed;
use App\Services\Billing\BillingProvider;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a user. When the last user of a company leaves, the company closes:
 * payments stop first, the public form shuts, and the nightly purge deletes
 * the clients' data once the retention period is over.
 */
class DeleteAccount
{
    public function __construct(private BillingProvider $billing) {}

    /**
     * @throws BillingFailed when the subscription could not be stopped: nothing is deleted then.
     */
    public function handle(User $user): void
    {
        $company = $user->company;
        $isLastUser = $company !== null && $company->users()->whereKeyNot($user->id)->doesntExist();

        if ($isLastUser) {
            $this->billing->cancelNow($company);
        }

        DB::transaction(function () use ($user, $company, $isLastUser): void {
            if ($isLastUser && $company->status !== CompanyStatus::Cancelled) {
                $company->update(['status' => CompanyStatus::Cancelled, 'cancelled_at' => now()]);
            }

            AuditLog::record('user.deleted', $company);
            $user->delete();
        });
    }
}
