<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\RappeloNumberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A phone number bought from the telephone provider, ready for an artisan.
 * Who has it is stored in one place only: companies.twilio_number.
 *
 * @property int $id
 * @property string $number
 * @property bool $can_send_sms
 * @property Carbon|null $released_at
 * @property Carbon $created_at
 * @property-read Company|null $company
 */
#[Fillable(['number', 'can_send_sms', 'released_at'])]
class RappeloNumber extends Model
{
    /** @use HasFactory<RappeloNumberFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'can_send_sms' => true,
        'released_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'can_send_sms' => 'boolean',
            'released_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<Company, $this>
     */
    public function company(): HasOne
    {
        return $this->hasOne(Company::class, 'twilio_number', 'number');
    }

    /**
     * Free numbers. One that an artisan gave back rests first: their phone may
     * still forward calls to it, and their clients still have it in their SMS.
     *
     * @param  Builder<RappeloNumber>  $query
     */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->whereDoesntHave('company')
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('released_at')
                ->orWhere('released_at', '<', now()->subDays(config('rappelo.numbers.rest_days'))));
    }

    public function availableAgainAt(): ?CarbonInterface
    {
        return $this->released_at?->copy()->addDays(config('rappelo.numbers.rest_days'));
    }

    public function isResting(): bool
    {
        return $this->availableAgainAt()?->isFuture() ?? false;
    }

    /**
     * Keeps the stock right whatever changes an artisan's number: the automatic
     * assignment, the admin by hand, or the deletion of a closed account.
     */
    public static function moved(?string $from, ?string $to): void
    {
        if ($from !== null) {
            self::query()->updateOrCreate(['number' => $from], ['released_at' => now()]);
        }

        if ($to !== null) {
            self::query()->updateOrCreate(['number' => $to], ['released_at' => null]);
        }
    }
}
