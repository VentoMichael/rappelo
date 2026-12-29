<?php

namespace Database\Factories;

use App\Enums\CompanyStatus;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $name = fake()->company(),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'phone' => '+32470'.fake()->numerify('######'),
            'verified_phone' => fn (array $attributes): string => $attributes['phone'],
            'setup_completed_at' => now(),
            'email' => fake()->unique()->safeEmail(),
            'twilio_number' => null,
            'accepts_urgent' => true,
            'status' => CompanyStatus::Trialing,
            'trial_ends_at' => now()->addDays(config('rappelo.trial_days')),
            'sms_quota' => 100,
            'sms_used_this_month' => 0,
            'sms_daily_cap' => 30,
        ];
    }

    /**
     * Just signed up: the phone is not confirmed and nothing is set up yet.
     */
    public function newlyRegistered(): static
    {
        return $this->state(fn (array $attributes) => [
            'verified_phone' => null,
            'setup_completed_at' => null,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CompanyStatus::Suspended,
            'suspended_at' => now(),
        ]);
    }
}
