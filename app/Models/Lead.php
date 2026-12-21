<?php

namespace App\Models;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $company_id
 * @property int $customer_id
 * @property int|null $call_id
 * @property int|null $service_type_id
 * @property bool $is_urgent
 * @property string $description
 * @property array<string, string>|null $triage_answers
 * @property LeadSource $source
 * @property LeadStatus $status
 * @property string $public_token
 * @property string|null $internal_note
 * @property string|null $decline_message
 * @property Carbon $consent_at
 * @property Carbon|null $opened_at
 * @property Carbon|null $callback_promised_at
 * @property Carbon $created_at
 * @property-read Company $company
 * @property-read Customer $customer
 * @property-read ServiceType|null $serviceType
 * @property-read Appointment|null $appointment
 */
#[Fillable([
    'company_id', 'customer_id', 'call_id', 'service_type_id', 'is_urgent', 'description',
    'triage_answers', 'source', 'status', 'internal_note', 'decline_message', 'consent_at',
    'opened_at', 'callback_promised_at',
])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use BelongsToCompany, HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Lead $lead): void {
            $lead->public_token ??= Str::random(48);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_urgent' => 'boolean',
            'triage_answers' => 'array',
            'source' => LeadSource::class,
            'status' => LeadStatus::class,
            'consent_at' => 'datetime',
            'opened_at' => 'datetime',
            'callback_promised_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Call, $this>
     */
    public function call(): BelongsTo
    {
        return $this->belongsTo(Call::class);
    }

    /**
     * @return BelongsTo<ServiceType, $this>
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    /**
     * @return HasMany<LeadPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(LeadPhoto::class);
    }

    /**
     * @return HasMany<SlotProposal, $this>
     */
    public function slotProposals(): HasMany
    {
        return $this->hasMany(SlotProposal::class)->orderBy('starts_at');
    }

    /**
     * @return HasOne<Appointment, $this>
     */
    public function appointment(): HasOne
    {
        return $this->hasOne(Appointment::class)->latestOfMany();
    }

    public function trackingUrl(): string
    {
        return route('tracking.show', $this->public_token);
    }

    public function title(): string
    {
        return $this->serviceType->label ?? __('Demande');
    }
}
