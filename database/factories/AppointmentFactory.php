<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory()->state(['status' => LeadStatus::Confirmed]),
            'company_id' => fn (array $attributes) => Lead::query()->withoutGlobalScopes()->whereKey($attributes['lead_id'])->value('company_id'),
            'starts_at' => $startsAt = now()->addDays(2)->setTime(10, 0),
            'ends_at' => $startsAt->addHour(),
            'status' => AppointmentStatus::Confirmed,
            'customer_confirmed_at' => now(),
        ];
    }
}
