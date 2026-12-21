<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->name(),
            'phone' => '+32470'.fake()->numerify('######'),
            'email' => fake()->safeEmail(),
            'address' => fake()->streetAddress(),
            'postcode' => '4000',
            'first_seen_at' => now(),
        ];
    }
}
