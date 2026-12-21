<?php

namespace App\Models;

use App\Enums\MessageStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\MessageLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
 */
#[Fillable(['company_id', 'lead_id', 'channel', 'recipient', 'template', 'body', 'provider_id', 'status', 'cost'])]
class MessageLog extends Model
{
    /** @use HasFactory<MessageLogFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MessageStatus::class,
        ];
    }
}
