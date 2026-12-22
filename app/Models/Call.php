<?php

namespace App\Models;

use App\Enums\CallerType;
use App\Enums\CallStatus;
use App\Enums\LeadSource;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\CallFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $company_id
 * @property string $provider_call_sid
 * @property string $public_token
 * @property string|null $from_number
 * @property CallerType $from_type
 * @property CallStatus $status
 * @property Carbon|null $sms_sent_at
 * @property int|null $lead_id
 * @property Carbon $created_at
 * @property-read Company $company
 */
#[Fillable(['company_id', 'provider_call_sid', 'from_number', 'from_type', 'status', 'sms_sent_at', 'lead_id'])]
class Call extends Model
{
    /**
     * Call ids starting with this prefix come from the simulator, not from a phone.
     */
    public const TEST_PREFIX = 'TEST-';

    /** @use HasFactory<CallFactory> */
    use BelongsToCompany, HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Call $call): void {
            $call->public_token ??= Str::random(24);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_type' => CallerType::class,
            'status' => CallStatus::class,
            'sms_sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function isTest(): bool
    {
        return str_starts_with($this->provider_call_sid, self::TEST_PREFIX);
    }

    /**
     * Whether this caller already received our SMS from the same artisan recently.
     * Simulated calls do not count: a test never keeps a real caller from being texted.
     */
    public function recentlyTexted(int $hours = 24): bool
    {
        return self::query()
            ->withoutGlobalScopes()
            ->where('company_id', $this->company_id)
            ->where('from_number', $this->from_number)
            ->whereKeyNot($this->getKey())
            ->whereNotLike('provider_call_sid', self::TEST_PREFIX.'%')
            ->where('sms_sent_at', '>=', now()->subHours($hours))
            ->exists();
    }

    public function formUrl(): string
    {
        return $this->company->publicUrl(LeadSource::Call, ['appel' => $this->public_token]);
    }
}
