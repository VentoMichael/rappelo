<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\PhoneNumber;
use Database\Factories\CustomerFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $postcode
 * @property string|null $locale
 * @property string|null $notes
 * @property Carbon|null $first_seen_at
 */
#[Fillable(['company_id', 'name', 'phone', 'email', 'address', 'postcode', 'locale', 'notes', 'first_seen_at'])]
class Customer extends Model implements HasLocalePreference
{
    /** @use HasFactory<CustomerFactory> */
    use BelongsToCompany, HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    /**
     * The language the client used on the form, else the artisan's.
     */
    public function preferredLocale(): string
    {
        return $this->locale ?? $this->company->preferredLocale();
    }

    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function routeNotificationForSms(): ?string
    {
        return $this->phone;
    }

    /**
     * Customers are reached by SMS when they gave a Belgian mobile, otherwise by e-mail.
     *
     * @return list<string>
     */
    public function preferredChannels(): array
    {
        return match (true) {
            PhoneNumber::isBelgianMobile($this->phone) => ['sms'],
            filled($this->email) => ['mail'],
            default => [],
        };
    }
}
