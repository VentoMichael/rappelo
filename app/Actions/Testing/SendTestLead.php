<?php

namespace App\Actions\Testing;

use App\Actions\Leads\CreateLead;
use App\Enums\LeadSource;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\ServiceType;

/**
 * Sends a request the way a client would, through the same action as the
 * public form: the artisan and the test client both get their real messages.
 */
class SendTestLead
{
    public function __construct(private CreateLead $createLead) {}

    /**
     * Give a phone to test a client reached by SMS, or an e-mail for a client
     * reached by e-mail.
     */
    public function handle(Company $company, ?string $phone, ?string $email, bool $isUrgent): Lead
    {
        $serviceType = self::serviceType($company, $isUrgent);

        return $this->createLead->handle($company, [
            'name' => self::customerName($company, $phone, $email),
            'phone' => $phone,
            'email' => $email,
            'address' => null,
            'postcode' => self::postcode($company),
            'description' => self::description($isUrgent),
            'service_type_id' => $serviceType?->id,
            'is_urgent' => $isUrgent,
            'triage_answers' => collect($serviceType->triage_questions ?? [])->mapWithKeys(fn (string $question): array => [$question => 'Oui'])->all(),
        ], LeadSource::Test);
    }

    public static function serviceType(Company $company, bool $isUrgent): ?ServiceType
    {
        return $company->serviceTypes()
            ->where('active', true)
            ->when($isUrgent, fn ($query) => $query->where('is_urgent_allowed', true))
            ->orderBy('id')
            ->first();
    }

    /**
     * Keeps the name of a client the artisan already knows under this contact.
     */
    public static function customerName(Company $company, ?string $phone, ?string $email): string
    {
        return Customer::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where($phone !== null ? 'phone' : 'email', $phone ?? $email)
            ->value('name') ?? __('Client d\'essai');
    }

    public static function postcode(Company $company): string
    {
        return $company->postcodes[0] ?? '4000';
    }

    public static function description(bool $isUrgent): string
    {
        return $isUrgent
            ? __('Essai : l\'eau coule sous l\'évier et le robinet principal est bloqué.')
            : __('Essai : le robinet de la cuisine goutte depuis hier.');
    }
}
