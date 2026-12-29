<?php

namespace App\Actions\Companies;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\TradeTemplates;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A new artisan: their company on a free trial, weekday opening hours, the
 * service types of their trade, and the user who signs in.
 */
class CreateCompany
{
    /**
     * @param  array{company_name: string, trade: string, phone: string, name: string, email: string, password?: string|null, accepted_terms?: bool}  $input
     */
    public function handle(array $input): User
    {
        return DB::transaction(function () use ($input): User {
            $phone = PhoneNumber::normalize($input['phone']);
            $email = Str::lower($input['email']);

            $company = Company::query()->create([
                'name' => $input['company_name'],
                'slug' => $this->uniqueSlug($input['company_name']),
                'trade' => $input['trade'],
                'phone' => $phone,
                'email' => $email,
                'status' => CompanyStatus::Trialing,
                'trial_ends_at' => now()->addDays(config('rappelo.trial_days')),
                'terms_accepted_at' => ($input['accepted_terms'] ?? false) ? now() : null,
            ]);

            foreach (range(1, 5) as $weekday) {
                $company->availabilityRules()->create(['weekday' => $weekday, 'start_time' => '08:00', 'end_time' => '17:00']);
            }

            foreach (TradeTemplates::serviceTypes($input['trade']) as $serviceType) {
                $company->serviceTypes()->create($serviceType);
            }

            return User::query()->create([
                'company_id' => $company->id,
                'name' => $input['name'],
                'email' => $email,
                'phone' => $phone,
                'password' => $input['password'] ?? Str::password(32),
            ]);
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'artisan';
        $slug = $base;
        $suffix = 2;

        while (Company::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
