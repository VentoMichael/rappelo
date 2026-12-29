<?php

namespace App\Models;

use App\Support\ClockTime;
use Database\Factories\SlotProposalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $lead_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property Carbon|null $chosen_at
 */
#[Fillable(['lead_id', 'starts_at', 'ends_at', 'chosen_at'])]
class SlotProposal extends Model
{
    /** @use HasFactory<SlotProposalFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'chosen_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function label(): string
    {
        return __(':day à :time', [
            'day' => ucfirst($this->starts_at->translatedFormat('l j F')),
            'time' => ClockTime::format($this->starts_at),
        ]);
    }
}
