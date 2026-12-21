<?php

namespace Database\Factories;

use App\Enums\CallerType;
use App\Enums\CallStatus;
use App\Models\Call;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Call>
 */
class CallFactory extends Factory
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
            'provider_call_sid' => 'CA'.Str::random(32),
            'from_number' => '+32470'.fake()->numerify('######'),
            'from_type' => CallerType::Mobile,
            'status' => CallStatus::Texted,
            'sms_sent_at' => now(),
        ];
    }
}
