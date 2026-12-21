<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $issuedAt = fake()->dateTimeBetween('-6 months');

        return [
            'company_id' => Company::factory(),
            'number' => 'RAP-'.fake()->unique()->numerify('####'),
            'period_start' => $issuedAt,
            'period_end' => (clone $issuedAt)->modify('+1 month'),
            'amount_excl_vat' => 2900,
            'vat' => 609,
            'amount_incl_vat' => 3509,
            'currency' => 'eur',
            'status' => 'paid',
            'provider' => 'stripe',
            'provider_invoice_id' => 'in_'.Str::random(14),
            'issued_at' => $issuedAt,
            'paid_at' => $issuedAt,
            'synced_at' => now(),
        ];
    }
}
