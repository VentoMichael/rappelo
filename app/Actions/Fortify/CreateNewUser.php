<?php

namespace App\Actions\Fortify;

use App\Actions\Companies\CreateCompany;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Rules\BelgianMobile;
use App\Support\TradeTemplates;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    private const ACCOUNTS_PER_HOUR = 5;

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
            'phone' => ['required', 'string', 'max:30', new BelgianMobile],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => __('Acceptez les conditions pour créer votre compte.'),
        ])->validate();

        // Each account can send SMS during its trial: nobody needs to open them in bulk.
        if (! RateLimiter::attempt('register:'.request()->ip(), self::ACCOUNTS_PER_HOUR, fn (): bool => true, 3600)) {
            throw ValidationException::withMessages(['email' => __('Trop de comptes créés depuis cette connexion. Réessayez dans une heure.')]);
        }

        return $this->createCompany->handle([
            'company_name' => $validated['company_name'],
            'trade' => $validated['trade'],
            'phone' => $validated['phone'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'accepted_terms' => true,
        ]);
    }
}
