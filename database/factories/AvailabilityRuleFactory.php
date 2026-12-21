<?php

namespace Database\Factories;

use App\Models\AvailabilityRule;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AvailabilityRule>
 */
class AvailabilityRuleFactory extends Factory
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
            'weekday' => 1,
            'start_time' => '08:00',
            'end_time' => '17:00',
        ];
    }
}
