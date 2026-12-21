<?php

namespace Database\Factories;

use App\Models\Lead;
use App\Models\LeadPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeadPhoto>
 */
class LeadPhotoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'path' => 'leads/photo.jpg',
            'size' => 1024,
        ];
    }
}
