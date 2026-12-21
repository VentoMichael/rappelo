<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\ServiceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceType>
 */
class ServiceTypeFactory extends Factory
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
            'label' => fake()->randomElement(['Fuite d\'eau', 'Débouchage', 'Chauffe-eau']),
            'duration_minutes' => 60,
            'is_urgent_allowed' => true,
            'triage_questions' => ['L\'eau coule-t-elle encore ?'],
            'active' => true,
        ];
    }
}
