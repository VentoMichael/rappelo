<?php

namespace Database\Factories;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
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
            'customer_id' => fn (array $attributes) => Customer::factory()->state(['company_id' => $attributes['company_id']]),
            'is_urgent' => false,
            'description' => fake()->sentence(12),
            'source' => LeadSource::Direct,
            'status' => LeadStatus::New,
            'consent_at' => now(),
        ];
    }

    public function urgent(): static
    {
        return $this->state(fn (array $attributes) => ['is_urgent' => true]);
    }
}
