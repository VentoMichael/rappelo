<?php

namespace App\Http\Requests;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class CorrectEmailRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Once the address is confirmed, it changes from the profile page.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasVerifiedEmail() === false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim($this->string('email')->toString()))]);
    }

    /**
     * The address receives login links: the password is asked, as on the profile page.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => $this->emailRules($this->user()?->id),
            'current_password' => $this->currentPasswordRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['current_password' => mb_strtolower(__('Mot de passe actuel'))];
    }
}
