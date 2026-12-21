<?php

namespace Database\Factories;

use App\Models\Lead;
use App\Models\SlotProposal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SlotProposal>
 */
class SlotProposalFactory extends Factory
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
            'starts_at' => $startsAt = now()->addDays(2)->setTime(10, 0),
            'ends_at' => $startsAt->addHour(),
        ];
    }
}
