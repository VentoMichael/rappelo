<?php

namespace App\Rules;

use App\Services\Peppol\UblInvoice;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A Belgian VAT number, needed to send invoices through Peppol.
 */
class BelgianVatNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || UblInvoice::enterpriseNumber($value) === null) {
            $fail(__('Numéro de TVA belge invalide (BE0123456789).'));
        }
    }
}
