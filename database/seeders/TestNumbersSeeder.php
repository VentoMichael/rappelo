<?php

namespace Database\Seeders;

use App\Enums\CallStatus;
use App\Models\Call;
use App\Models\Company;
use App\Models\Customer;
use App\Models\RappeloNumber;
use App\Support\PhoneNumber;
use Illuminate\Database\Seeder;

/**
 * Ready-made numbers to test calls: a Rappelo number for each demo artisan,
 * and known clients who just called Plomberie Dupont.
 *
 * It only adds what is missing, so it can run on a database already in use:
 * php artisan db:seed --class=TestNumbersSeeder
 */
class TestNumbersSeeder extends Seeder
{
    /**
     * No Belgian subscriber number starts with 0 after the area code: these can
     * never belong to someone, even if a forwarding code is dialled by mistake.
     *
     * @var array<string, string>
     */
    public const RAPPELO_NUMBERS = [
        'plomberie-dupont' => '+3240000001',
        'electricite-martin' => '+3240000002',
        'slotenmakerij-peeters' => '+3240000003',
        'toitures-renard' => '+3240000004',
        'sanitaire-lemaire' => '+3240000005',
        'chauffage-collard' => '+3240000006',
    ];

    /**
     * Free numbers, for the artisans who sign up while testing.
     *
     * @var list<string>
     */
    private const FREE_NUMBERS = ['+3240000007', '+3240000008', '+3240000009'];

    /**
     * @var list<array{name: string, phone: string, address: string, postcode: string}>
     */
    private const CLIENTS = [
        ['name' => 'Luc Mobile', 'phone' => '+32470000001', 'address' => 'Rue Saint-Gilles 21, Liège', 'postcode' => '4000'],
        ['name' => 'Nadia Mobile', 'phone' => '+32470000002', 'address' => 'Rue du Molinay 14, Seraing', 'postcode' => '4100'],
        ['name' => 'Paul Fixe', 'phone' => '+3240000011', 'address' => 'Rue de Campine 5, Liège', 'postcode' => '4000'],
        ['name' => 'Emma Hors Zone', 'phone' => '+32470000003', 'address' => 'Avenue Louise 100, Bruxelles', 'postcode' => '1050'],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Ces numéros sont fictifs : rien n\'est ajouté en production.');

            return;
        }

        foreach (self::RAPPELO_NUMBERS as $slug => $number) {
            Company::query()->where('slug', $slug)->whereNull('twilio_number')->first()?->update(['twilio_number' => $number]);
        }

        foreach (self::FREE_NUMBERS as $number) {
            RappeloNumber::query()->firstOrCreate(['number' => $number]);
        }

        $company = Company::query()->firstWhere('slug', 'plomberie-dupont');

        if ($company === null) {
            $this->command->warn('Plomberie Dupont n\'existe pas : lancez d\'abord php artisan db:seed.');

            return;
        }

        foreach ($this->clients() as $index => $client) {
            $customer = Customer::query()->withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $company->id, 'phone' => $client['phone']],
                [...$client, 'first_seen_at' => now()],
            );

            $this->addMissedCall($company, $customer, $index);
        }
    }

    /**
     * The developer's own number comes from the .env file, never from the code.
     *
     * @return list<array{name: string, phone: string, address: string, postcode: string}>
     */
    private function clients(): array
    {
        $ownNumber = PhoneNumber::normalize(config('rappelo.test.phone'));

        return $ownNumber === null
            ? self::CLIENTS
            : [...self::CLIENTS, ['name' => 'Moi (client de test)', 'phone' => $ownNumber, 'address' => 'Place Saint-Lambert 1, Liège', 'postcode' => '4000']];
    }

    private function addMissedCall(Company $company, Customer $customer, int $index): void
    {
        $isMobile = PhoneNumber::isBelgianMobile($customer->phone);
        $calledAt = now()->subMinutes(5 * ($index + 1));

        Call::query()->withoutGlobalScopes()->firstOrCreate(
            ['provider_call_sid' => Call::TEST_PREFIX."seed-{$company->id}-{$index}"],
            [
                'company_id' => $company->id,
                'from_number' => $customer->phone,
                'from_type' => PhoneNumber::type($customer->phone),
                'status' => $isMobile ? CallStatus::Texted : CallStatus::NotTexted,
                'sms_sent_at' => $isMobile ? $calledAt : null,
                'created_at' => $calledAt,
            ],
        );
    }
}
