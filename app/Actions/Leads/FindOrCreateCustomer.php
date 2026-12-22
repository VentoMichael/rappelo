<?php

namespace App\Actions\Leads;

use App\Models\Company;
use App\Models\Customer;
use App\Support\PhoneNumber;

class FindOrCreateCustomer
{
    /**
     * Returning clients are recognised by phone, or by e-mail when they give no
     * phone, so the artisan sees their history in one place. The form is public:
     * knowing someone's e-mail must not be enough to replace their phone number
     * and receive their messages, so known contact details are never changed.
     *
     * @param  array{name: string, phone: ?string, email: ?string, address: ?string, postcode: ?string, locale?: string}  $input
     */
    public function handle(Company $company, array $input): Customer
    {
        $phone = PhoneNumber::normalize($input['phone']);
        $email = filled($input['email']) ? mb_strtolower($input['email']) : null;

        $customer = Customer::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where($phone !== null ? ['phone' => $phone] : ['email' => $email])
            ->first();

        $attributes = array_filter([
            'name' => $input['name'],
            'phone' => $phone,
            'email' => $email,
            'address' => $input['address'],
            'postcode' => $input['postcode'],
            'locale' => $input['locale'] ?? null,
        ]);

        if ($customer === null) {
            return Customer::query()->create([
                'company_id' => $company->id,
                'first_seen_at' => now(),
                ...$attributes,
            ]);
        }

        $customer->update([
            ...$attributes,
            'phone' => $customer->phone ?? $phone,
            'email' => $customer->email ?? $email,
        ]);

        return $customer;
    }
}
