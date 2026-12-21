<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\CompanyStatus;
use App\Enums\LeadSource;
use App\Enums\MessageStatus;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Cashier\Billable;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $phone
 * @property string $email
 * @property string|null $twilio_number
 * @property string|null $voice_message
 * @property list<string>|null $postcodes
 * @property bool $accepts_urgent
 * @property bool $notify_via_sms
 * @property bool $notify_via_mail
 * @property CompanyStatus $status
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $grace_ends_at
 * @property Carbon|null $suspended_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $data_purged_at
 * @property string|null $missed_call_sms
 * @property string|null $stripe_id
 * @property int $sms_quota
 * @property int $sms_used_this_month
 * @property int $sms_daily_cap
 * @property list<string>|null $allowed_embed_domains
 */
#[Fillable([
    'name', 'slug', 'phone', 'email', 'twilio_number', 'voice_message', 'postcodes',
    'accepts_urgent', 'notify_via_sms', 'notify_via_mail', 'status', 'trial_ends_at',
    'grace_ends_at', 'suspended_at', 'sms_quota', 'sms_used_this_month', 'sms_daily_cap',
    'allowed_embed_domains', 'cancelled_at', 'data_purged_at', 'missed_call_sms',
])]
class Company extends Model
{
    public const DEFAULT_MISSED_CALL_SMS = 'Bonjour, ici {entreprise}. Je suis sur chantier et je n\'ai pas pu décrocher. Décrivez votre demande ici, avec une photo si possible : {lien}. Je vous réponds dès que possible.';

    public const SMS_SAFETY_REMINDER = 'En cas de danger immédiat : 112.';

    /** @use HasFactory<CompanyFactory> */
    use Billable, HasFactory, Notifiable;

    /**
     * Same defaults as the database, so a freshly created model behaves like a loaded one.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'accepts_urgent' => true,
        'notify_via_sms' => true,
        'notify_via_mail' => true,
        'status' => 'trialing',
        'sms_quota' => 100,
        'sms_used_this_month' => 0,
        'sms_daily_cap' => 30,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'postcodes' => 'array',
            'allowed_embed_domains' => 'array',
            'accepts_urgent' => 'boolean',
            'notify_via_sms' => 'boolean',
            'notify_via_mail' => 'boolean',
            'status' => CompanyStatus::class,
            'trial_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'suspended_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'data_purged_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<ServiceType, $this>
     */
    public function serviceTypes(): HasMany
    {
        return $this->hasMany(ServiceType::class);
    }

    /**
     * @return HasMany<AvailabilityRule, $this>
     */
    public function availabilityRules(): HasMany
    {
        return $this->hasMany(AvailabilityRule::class);
    }

    /**
     * @return HasMany<Call, $this>
     */
    public function calls(): HasMany
    {
        return $this->hasMany(Call::class);
    }

    /**
     * @return HasMany<Customer, $this>
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * @return HasMany<MessageLog, $this>
     */
    public function messageLogs(): HasMany
    {
        return $this->hasMany(MessageLog::class);
    }

    public function isOperational(): bool
    {
        return $this->status->isOperational();
    }

    public function canSendMessages(): bool
    {
        return config('rappelo.sms_enabled')
            && Setting::get(Setting::SMS_ENABLED, true)
            && $this->isOperational()
            && $this->sms_used_this_month < $this->sms_quota;
    }

    public function hasReachedDailySmsCap(): bool
    {
        return $this->messageLogs()
            ->withoutGlobalScopes()
            ->where('channel', 'sms')
            ->where('status', MessageStatus::Sent)
            ->where('created_at', '>=', now()->startOfDay())
            ->count() >= $this->effectiveDailySmsCap();
    }

    /**
     * The artisan's own daily cap, lowered by the global cap set in the admin if any.
     */
    public function effectiveDailySmsCap(): int
    {
        $globalCap = Setting::get(Setting::SMS_DAILY_CAP);

        return $globalCap === null ? $this->sms_daily_cap : min($this->sms_daily_cap, (int) $globalCap);
    }

    /**
     * Belgian VAT added to every subscription invoice (Cashier).
     *
     * @return list<string>
     */
    public function taxRates(): array
    {
        $taxRate = config('rappelo.billing.tax_rate');

        return filled($taxRate) ? [(string) $taxRate] : [];
    }

    /**
     * @return list<string>
     */
    public function preferredLocales(): array
    {
        return ['fr-BE', 'fr'];
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function billingInvoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Public form link, tagged with its source so the artisan sees where requests come from.
     *
     * @param  array<string, string>  $extra
     */
    public function publicUrl(?LeadSource $source = null, array $extra = []): string
    {
        $query = array_filter(['src' => $source?->value, ...$extra]);

        return route('public.form', ['company' => $this->slug, ...$query]);
    }

    public function embedUrl(): string
    {
        return route('public.embed', ['company' => $this->slug, 'src' => LeadSource::Site->value]);
    }

    public function formattedPhone(): string
    {
        return PhoneNumber::format($this->phone);
    }

    public function servesPostcode(?string $postcode): bool
    {
        return blank($this->postcodes) || in_array(trim((string) $postcode), $this->postcodes, true);
    }

    /**
     * Short text told to the client about when the artisan will answer.
     * Built from the artisan's opening hours so we never promise what they cannot keep.
     */
    public function responsePromise(?CarbonImmutable $at = null): string
    {
        $at ??= CarbonImmutable::now();
        $rules = $this->availabilityRules->sortBy('start_time');

        if ($rules->isEmpty()) {
            return 'Je vous réponds dès que possible.';
        }

        foreach (range(0, 7) as $offset) {
            $day = $at->addDays($offset);

            foreach ($rules->where('weekday', $day->dayOfWeekIso) as $rule) {
                $opensAt = $day->setTimeFromTimeString($rule->start_time);
                $closesAt = $day->setTimeFromTimeString($rule->end_time);

                if ($offset === 0 && $at->between($opensAt, $closesAt)) {
                    return 'Je vous réponds dès que possible aujourd\'hui.';
                }

                if ($opensAt->greaterThan($at)) {
                    $when = match ($offset) {
                        0 => 'aujourd\'hui',
                        1 => 'demain',
                        default => $opensAt->translatedFormat('l'),
                    };

                    return sprintf('Je vous réponds %s à partir de %s.', $when, $opensAt->format('G\hi'));
                }
            }
        }

        return 'Je vous réponds dès que possible.';
    }

    /**
     * Next free start times within the opening hours, so the artisan can
     * propose slots in one tap. Times already taken by a confirmed
     * appointment are skipped.
     *
     * @return list<CarbonImmutable>
     */
    public function suggestedSlots(int $durationMinutes, int $count = 6, ?CarbonImmutable $from = null): array
    {
        $from ??= CarbonImmutable::now()->addHours(2);
        $rules = $this->availabilityRules->sortBy('start_time');
        $taken = $this->appointments()
            ->withoutGlobalScopes()
            ->where('status', AppointmentStatus::Confirmed)
            ->where('ends_at', '>', $from)
            ->get(['starts_at', 'ends_at']);

        $suggestions = [];

        foreach (range(0, 14) as $offset) {
            $day = $from->startOfDay()->addDays($offset);

            foreach ($rules->where('weekday', $day->dayOfWeekIso) as $rule) {
                $cursor = $day->setTimeFromTimeString($rule->start_time);
                $closesAt = $day->setTimeFromTimeString($rule->end_time);

                while ($cursor->addMinutes($durationMinutes)->lessThanOrEqualTo($closesAt)) {
                    $end = $cursor->addMinutes($durationMinutes);
                    $overlaps = $taken->contains(fn (Appointment $appointment): bool => $appointment->starts_at->lessThan($end) && $appointment->ends_at->greaterThan($cursor));

                    if ($cursor->greaterThanOrEqualTo($from) && ! $overlaps) {
                        $suggestions[] = $cursor;

                        if (count($suggestions) >= $count) {
                            return $suggestions;
                        }
                    }

                    $cursor = $cursor->addMinutes(max($durationMinutes, 120));
                }
            }
        }

        return $suggestions;
    }

    /**
     * The message the caller hears when the artisan does not pick up.
     */
    public function spokenMessage(): string
    {
        if (! $this->isOperational()) {
            return sprintf('Bonjour, vous êtes bien chez %s. Vous pouvez rappeler le %s. Au revoir.', $this->name, $this->formattedPhone());
        }

        $message = filled($this->voice_message)
            ? $this->voice_message
            : sprintf('Bonjour, vous êtes bien chez %s. Je suis sur chantier et je ne peux pas décrocher. Vous allez recevoir un SMS avec un lien pour décrire votre demande. Je vous réponds dès que possible.', $this->name);

        return $message.' '.config('rappelo.safety_message');
    }

    /**
     * The SMS sent to a caller the artisan missed. Artisans may write their own
     * text with the {entreprise} and {lien} placeholders; the emergency reminder
     * is always kept.
     */
    public function missedCallSms(string $formUrl): string
    {
        $template = filled($this->missed_call_sms) ? $this->missed_call_sms : self::DEFAULT_MISSED_CALL_SMS;

        $message = strtr($template, ['{entreprise}' => $this->name, '{lien}' => $formUrl]);

        if (! str_contains($message, '112')) {
            $message .= ' '.self::SMS_SAFETY_REMINDER;
        }

        return $message;
    }
}
