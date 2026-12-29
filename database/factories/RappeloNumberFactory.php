<?php

namespace Database\Factories;

use App\Models\RappeloNumber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RappeloNumber>
 */
class RappeloNumberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => '+3246'.fake()->unique()->numerify('#######'),
            'can_send_sms' => true,
            'released_at' => null,
        ];
    }
}
