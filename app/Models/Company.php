<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\CompanyStatus;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\MessageStatus;
use App\Services\Peppol\UblInvoice;
use App\Support\ClockTime;
use App\Support\Locales;
use App\Support\PhoneNumber;
use App\Support\TradeTemplates;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\CompanyFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Cashier\Billable;
use NotificationChannels\WebPush\PushSubscription;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $trade
 * @property string $phone
 * @property string|null $verified_phone
 * @property string $email
 * @property string $locale
 * @property string|null $vat_number
 * @property string|null $billing_address
 * @property string|null $billing_postcode
 * @property string|null $billing_city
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
 * @property Carbon|null $setup_completed_at
 * @property Carbon|null $terms_accepted_at
 * @property string|null $missed_call_sms
 * @property string|null $stripe_id
 * @property int $sms_quota
 * @property int $sms_used_this_month
 * @property int $sms_daily_cap
 * @property list<string>|null $allowed_embed_domains
 */
#[Fillable([
    'name', 'slug', 'trade', 'phone', 'email', 'twilio_number', 'voice_message', 'postcodes',
    'accepts_urgent', 'notify_via_sms', 'notify_via_mail', 'status', 'trial_ends_at',
    'grace_ends_at', 'suspended_at', 'sms_quota', 'sms_used_this_month', 'sms_daily_cap',
    'allowed_embed_domains', 'cancelled_at', 'data_purged_at', 'missed_call_sms',
    'locale', 'vat_number', 'billing_address', 'billing_postcode', 'billing_city',
    'verified_phone', 'setup_completed_at', 'terms_accepted_at',
])]
class Company extends Model implements HasLocalePreference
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
        'locale' => 'fr',
        'accepts_urgent' => true,
        'notify_via_sms' => true,
        'notify_via_mail' => true,
        'status' => 'trialing',
        'sms_quota' => 100,
        'sms_used_this_month' => 0,
        'sms_daily_cap' => 30,
        'twilio_number' => null,
        'verified_phone' => null,
        'setup_completed_at' => null,
        'terms_accepted_at' => null,
    ];

    protected static function booted(): void
    {
        static::created(function (Company $company): void {
            RappeloNumber::moved(null, $company->twilio_number);
        });

        static::updated(function (Company $company): void {
            if ($company->wasChanged('twilio_number')) {
                RappeloNumber::moved($company->getOriginal('twilio_number'), $company->twilio_number);
            }
        });
    }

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
            'setup_completed_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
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

    public function routeNotificationForSms(): string
    {
        return $this->phone;
    }

    /**
     * Push notifications go to every device on which someone from this
     * company turned them on.
     *
     * @return Collection<int, PushSubscription>
     */
    public function routeNotificationForWebPush(): Collection
    {
        return PushSubscription::query()
            ->whereHasMorph('subscribable', User::class, fn (Builder $query): Builder => $query->where('company_id', $this->id))
            ->get();
    }

    /**
     * Turning notifications on from a device is the artisan's consent, so
     * there is no separate setting: no device, no push.
     */
    public function canReceivePush(): bool
    {
        return filled(config('webpush.vapid.public_key'))
            && filled(config('webpush.vapid.private_key'))
            && $this->routeNotificationForWebPush()->isNotEmpty();
    }

    /**
     * Requests that wait for an answer from the artisan.
     */
    public function openLeadsCount(): int
    {
        return $this->leads()->whereIn('status', [LeadStatus::New, LeadStatus::CallingBack])->count();
    }

    public function isOperational(): bool
    {
        return $this->status->isOperational();
    }

    /**
     * A new account texts nobody before its owner confirmed a phone of their own.
     */
    public function canSendMessages(): bool
    {
        return $this->smsServiceIsOn()
            && $this->verified_phone !== null
            && $this->sms_used_this_month < $this->sms_quota;
    }

    private function smsServiceIsOn(): bool
    {
        return config('rappelo.sms_enabled')
            && Setting::get(Setting::SMS_ENABLED, true)
            && $this->isOperational();
    }

    public function canSendVerificationSms(): bool
    {
        return $this->smsServiceIsOn() && ! $this->hasReachedDailySmsCap();
    }

    /**
     * Keeps the first acceptance: at sign-up, or later for an artisan installed by an admin.
     */
    public function acceptTerms(): void
    {
        if ($this->terms_accepted_at === null) {
            $this->update(['terms_accepted_at' => now()]);
            AuditLog::record('company.terms_accepted', $this);
        }
    }

    /**
     * Whether the current phone is the one that was confirmed. The messages to
     * the artisan name their clients: they never go to a number typed by mistake.
     */
    public function hasVerifiedPhone(): bool
    {
        return $this->verified_phone !== null && $this->verified_phone === $this->phone;
    }

    public function canReceiveNumber(): bool
    {
        return $this->twilio_number === null && $this->verified_phone !== null && $this->isOperational();
    }

    /**
     * @param  Builder<Company>  $query
     */
    #[Scope]
    protected function waitingForNumber(Builder $query): void
    {
        $query->whereNull('twilio_number')
            ->whereNotNull('verified_phone')
            ->whereIn('status', CompanyStatus::operational());
    }

    /**
     * The code to dial once to send unanswered calls to the Rappelo number.
     */
    public function forwardingCode(): ?string
    {
        return $this->twilio_number === null ? null : "**61*{$this->twilio_number}#";
    }

    /**
     * Their own number, or the shared one while they have none or theirs only takes calls.
     */
    public function smsSender(): string
    {
        $isVoiceOnly = $this->twilio_number !== null
            && RappeloNumber::query()->where('number', $this->twilio_number)->where('can_send_sms', false)->exists();

        return $this->twilio_number === null || $isVoiceOnly ? (string) config('rappelo.sms_from') : $this->twilio_number;
    }

    /**
     * A real forwarded call arrived: the artisan dialled the code and it works.
     */
    public function hasReceivedRealCall(): bool
    {
        return $this->calls()->withoutGlobalScopes()->where('company_id', $this->id)
            ->whereNotLike('provider_call_sid', Call::TEST_PREFIX.'%')
            ->exists();
    }

    /**
     * Whether an SMS sent now would leave: service, monthly quota and daily cap.
     */
    public function canSendSmsNow(): bool
    {
        return $this->canSendMessages() && ! $this->hasReachedDailySmsCap();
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
     * Languages for Stripe's checkout and invoices.
     *
     * @return list<string>
     */
    public function preferredLocales(): array
    {
        return [$this->locale.'-BE', $this->locale];
    }

    /**
     * Language of the e-mails and SMS the artisan receives, and the default
     * language of the messages sent to their clients.
     */
    public function preferredLocale(): string
    {
        return $this->locale ?: Locales::DEFAULT;
    }

    /**
     * @return array{line1: string|null, postcode: string|null, city: string|null, country: string}|null
     */
    public function billingAddressLines(): ?array
    {
        if (blank($this->billing_address) && blank($this->billing_city)) {
            return null;
        }

        return ['line1' => $this->billing_address, 'postcode' => $this->billing_postcode, 'city' => $this->billing_city, 'country' => 'BE'];
    }

    /**
     * Belgian enterprise number (10 digits), used as the Peppol address.
     */
    public function enterpriseNumber(): ?string
    {
        return UblInvoice::enterpriseNumber($this->vat_number);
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
     * Other artisans of the same trade who work in the client's area, to help a
     * client this artisan has to refuse. Those who named the postcode come
     * first; the order then changes from one request to the next, so that
     * nobody is always recommended first.
     *
     * @return Collection<int, Company>
     */
    public function alternativesFor(Lead $lead, int $limit = 3): Collection
    {
        $isPractice = $lead->isTest() && app()->isProduction();

        if ($this->trade === null || $this->trade === TradeTemplates::OTHER || $isPractice) {
            return new Collection;
        }

        $postcode = $lead->customer->postcode;

        return self::query()
            ->whereKeyNot($this->id)
            ->where('trade', $this->trade)
            ->whereIn('status', CompanyStatus::operational())
            ->when($lead->is_urgent, fn (Builder $query): Builder => $query->where('accepts_urgent', true))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('postcodes')
                ->when(filled($postcode), fn (Builder $query): Builder => $query->orWhereJsonContains('postcodes', $postcode)))
            ->get()
            ->sortBy([
                fn (Company $a, Company $b): int => blank($a->postcodes) <=> blank($b->postcodes),
                fn (Company $a, Company $b): int => crc32("{$lead->id}-{$a->id}") <=> crc32("{$lead->id}-{$b->id}"),
            ])
            ->take($limit)
            ->values();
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
            return __('Je vous réponds dès que possible.');
        }

        foreach (range(0, 7) as $offset) {
            $day = $at->addDays($offset);

            foreach ($rules->where('weekday', $day->dayOfWeekIso) as $rule) {
                $opensAt = $day->setTimeFromTimeString($rule->start_time);
                $closesAt = $day->setTimeFromTimeString($rule->end_time);

                if ($offset === 0 && $at->between($opensAt, $closesAt)) {
                    return __('Je vous réponds dès que possible aujourd\'hui.');
                }

                if ($opensAt->greaterThan($at)) {
                    $time = ClockTime::format($opensAt);

                    return match ($offset) {
                        0 => __('Je vous réponds aujourd\'hui à partir de :time.', ['time' => $time]),
                        1 => __('Je vous réponds demain à partir de :time.', ['time' => $time]),
                        default => __('Je vous réponds :day à partir de :time.', ['day' => $opensAt->translatedFormat('l'), 'time' => $time]),
                    };
                }
            }
        }

        return __('Je vous réponds dès que possible.');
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
     * Whether a confirmed appointment of another request overlaps this period.
     */
    public function isBooked(CarbonInterface $startsAt, CarbonInterface $endsAt, Lead $except): bool
    {
        return $this->appointments()
            ->withoutGlobalScopes()
            ->where('status', AppointmentStatus::Confirmed)
            ->where('lead_id', '!=', $except->id)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();
    }

    /**
     * The message the caller hears when the artisan does not pick up.
     */
    public function spokenMessage(): string
    {
        if (! $this->isOperational()) {
            return __('Bonjour, vous êtes bien chez :name. Vous pouvez rappeler le :phone. Au revoir.', ['name' => $this->name, 'phone' => $this->formattedPhone()]);
        }

        $message = filled($this->voice_message)
            ? $this->voice_message
            : __('Bonjour, vous êtes bien chez :name. Je suis sur chantier et je ne peux pas décrocher. Vous allez recevoir un SMS avec un lien pour décrire votre demande. Je vous réponds dès que possible.', ['name' => $this->name]);

        return $message.' '.__(config('rappelo.safety_message'));
    }

    /**
     * The SMS sent to a caller the artisan missed. Artisans may write their own
     * text with the {entreprise} and {lien} placeholders; the emergency reminder
     * is always kept.
     */
    public function missedCallSms(string $formUrl): string
    {
        $template = filled($this->missed_call_sms) ? $this->missed_call_sms : Locales::text(self::DEFAULT_MISSED_CALL_SMS);

        $message = strtr($template, ['{entreprise}' => $this->name, '{lien}' => $formUrl]);

        if (! str_contains($message, '112')) {
            $message .= ' '.Locales::text(self::SMS_SAFETY_REMINDER);
        }

        return $message;
    }
}
