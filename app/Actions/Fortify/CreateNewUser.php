<?php

namespace App\Actions\Fortify;

use App\Actions\Companies\CreateCompany;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Support\PhoneNumber;
use App\Support\TradeTemplates;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private readonly CreateCompany $createCompany) {}

    /**
     * Validate and create a newly registered artisan: their company, on a free trial, and their user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $validated = Validator::make($input, [
            ...$this->profileRules(),
            'company_name' => ['required', 'string', 'max:120'],
            'trade' => ['required', Rule::in(array_keys(TradeTemplates::TRADES))],
            'phone' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, Closure $fail): void {
                if (PhoneNumber::normalize((string) $value) === null) {
                    $fail(__('Ce numéro ne semble pas valide.'));
                }
            }],
            'password' => $this->passwordRules(),
        ])->validate();

        return $this->createCompany->handle([
            'company_name' => $validated['company_name'],
            'trade' => $validated['trade'],
            'phone' => $validated['phone'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);
    }
}
