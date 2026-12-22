<?php

namespace App\Models\Concerns;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Scopes every query to the artisan of the signed-in user, and fills
 * company_id on creation. Public routes, webhooks and jobs run without a
 * signed-in artisan and must scope their queries explicitly.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query): void {
            $user = Auth::user();

            // Only Rappelo staff see every artisan. Anyone else without a company sees nothing.
            if ($user !== null && ! ($user->is_admin && $user->company_id === null)) {
                $query->where($query->qualifyColumn('company_id'), $user->company_id);
            }
        });

        static::creating(function (self $model): void {
            $model->company_id ??= Auth::user()?->company_id;
        });
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
