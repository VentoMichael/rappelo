<?php

namespace App\Rules;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A Belgian mobile: the only numbers Rappelo sends SMS to.
 */
class BelgianMobile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PhoneNumber::isBelgianMobile($value)) {
            $fail(__('Indiquez un GSM belge (04…).'));
        }
    }
}
