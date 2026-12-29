<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Models\Concerns\BelongsToCompany;
use App\Support\ClockTime;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $company_id
 * @property int $lead_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property AppointmentStatus $status
 * @property Carbon|null $reminder_sent_at
 * @property Carbon|null $customer_confirmed_at
 * @property Carbon $created_at
 * @property-read Lead $lead
 * @property-read Company $company
 */
#[Fillable(['company_id', 'lead_id', 'starts_at', 'ends_at', 'status', 'reminder_sent_at', 'customer_confirmed_at'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use BelongsToCompany, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'reminder_sent_at' => 'datetime',
            'customer_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * Appointments booked less than a day ahead get no reminder: the client
     * just agreed on the time.
     */
    public function willBeReminded(): bool
    {
        return $this->created_at->diffInHours($this->starts_at) >= 24;
    }

    public function label(): string
    {
        return __(':day à :time', [
            'day' => ucfirst($this->starts_at->translatedFormat('l j F')),
            'time' => ClockTime::format($this->starts_at),
        ]);
    }
}
