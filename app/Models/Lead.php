<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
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
 * @property Carbon|null $consent_at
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
     * The same time may be proposed to several clients: the first to choose gets it.
     */
    public function isSlotTaken(SlotProposal $slot): bool
    {
        return $this->company->isBooked($slot->starts_at, $slot->ends_at, except: $this);
    }

    /**
     * Whether the client can still choose one of the proposed times.
     */
    public function hasFreeSlot(): bool
    {
        return $this->slotProposals->contains(
            fn (SlotProposal $slot): bool => $slot->chosen_at === null && $slot->starts_at->isFuture() && ! $this->isSlotTaken($slot),
        );
    }

    /**
     * Whether the client picked the appointment among the proposed times. If
     * not, the artisan set it after an agreement by phone.
     */
    public function hasChosenAppointment(): bool
    {
        return $this->appointment !== null && $this->slotProposals->contains(
            fn (SlotProposal $slot): bool => $slot->chosen_at !== null && $slot->starts_at->equalTo($this->appointment->starts_at),
        );
    }

    /**
     * @return HasOne<Appointment, $this>
     */
    public function appointment(): HasOne
    {
        return $this->hasOne(Appointment::class)->latestOfMany();
    }

    /**
     * The time is free again for other clients, and no reminder leaves.
     */
    public function cancelAppointment(): void
    {
        Appointment::query()
            ->withoutGlobalScopes()
            ->where('lead_id', $this->id)
            ->where('status', AppointmentStatus::Confirmed)
            ->update(['status' => AppointmentStatus::Cancelled]);
    }

    /**
     * Whether the client can still move, cancel or note down their appointment.
     */
    public function hasUpcomingAppointment(): bool
    {
        return $this->status === LeadStatus::Confirmed && $this->appointment?->starts_at->isFuture() === true;
    }

    /**
     * Whether the client can ask for other times: before the appointment, or
     * when none of the proposed times is left.
     */
    public function canBeRescheduled(): bool
    {
        return match ($this->status) {
            LeadStatus::Confirmed => $this->hasUpcomingAppointment(),
            LeadStatus::SlotsProposed => ! $this->hasFreeSlot(),
            default => false,
        };
    }

    /**
     * Sent from the test page, or from the form opened after a simulated call.
     */
    public function isTest(): bool
    {
        return $this->source === LeadSource::Test || $this->call?->isTest() === true;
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
