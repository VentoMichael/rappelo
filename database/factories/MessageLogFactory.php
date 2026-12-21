<?php

namespace Database\Factories;

use App\Enums\MessageStatus;
use App\Models\Company;
use App\Models\MessageLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageLog>
 */
class MessageLogFactory extends Factory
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
            'channel' => 'sms',
            'recipient' => '+32470'.fake()->numerify('######'),
            'template' => 'customer_missed_call',
            'body' => fake()->sentence(),
            'status' => MessageStatus::Sent,
            'cost' => 0.08,
        ];
    }
}
