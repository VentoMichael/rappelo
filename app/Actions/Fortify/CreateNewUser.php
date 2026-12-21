<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\User;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered artisan: their company, on a free trial, and their user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'company_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, Closure $fail): void {
                if (PhoneNumber::normalize((string) $value) === null) {
                    $fail(__('Ce numéro ne semble pas valide.'));
                }
            }],
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $phone = PhoneNumber::normalize($input['phone']);

            $company = Company::query()->create([
                'name' => $input['company_name'],
                'slug' => $this->uniqueSlug($input['company_name']),
                'phone' => $phone,
                'email' => Str::lower($input['email']),
                'status' => CompanyStatus::Trialing,
                'trial_ends_at' => now()->addDays(config('rappelo.trial_days')),
            ]);

            foreach (range(1, 5) as $weekday) {
                $company->availabilityRules()->create(['weekday' => $weekday, 'start_time' => '08:00', 'end_time' => '17:00']);
            }

            return User::create([
                'company_id' => $company->id,
                'name' => $input['name'],
                'email' => $input['email'],
                'phone' => $phone,
                'password' => $input['password'],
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
