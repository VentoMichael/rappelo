<?php

namespace App\Models;

use App\Enums\MessageStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\MessageLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $company_id
 * @property int|null $lead_id
 * @property string $channel
 * @property string $recipient
 * @property string $template
 * @property string $body
 * @property string|null $provider_id
 * @property MessageStatus $status
 * @property string|null $cost
 * @property bool $is_test
 * @property string|null $error
 * @property Carbon $created_at
 */
#[Fillable(['company_id', 'lead_id', 'channel', 'recipient', 'template', 'body', 'provider_id', 'status', 'cost', 'is_test', 'error'])]
class MessageLog extends Model
{
    /** @use HasFactory<MessageLogFactory> */
    use BelongsToCompany, HasFactory;

    public function isForClient(): bool
    {
        return str_starts_with($this->template, 'customer_');
    }

    /**
     * Written to the log by a demo provider: nobody received it.
     */
    public function isSimulated(): bool
    {
        return match ($this->channel) {
            'sms' => str_starts_with((string) $this->provider_id, 'log-'),
            'mail' => in_array(config('mail.default'), ['log', 'array'], true),
            default => false,
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MessageStatus::class,
            'is_test' => 'boolean',
        ];
    }
}
