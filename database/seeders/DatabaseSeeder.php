<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\CallerType;
use App\Enums\CallStatus;
use App\Enums\CompanyStatus;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Appointment;
use App\Models\Call;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\User;
use App\Support\TradeTemplates;
use Illuminate\Database\Seeder;

/**
 * The demo artisan "Plomberie Dupont" used in presentations, plus a few
 * other artisans so the admin has something to show.
 * Sign in with dupont@example.com / password, or admin@example.com / password.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::factory()->create([
            'name' => 'Plomberie Dupont',
            'slug' => 'plomberie-dupont',
            'trade' => 'plombier',
            'phone' => '+32470123456',
            'email' => 'dupont@example.com',
            'vat_number' => 'BE0123456749',
            'billing_address' => 'Rue de la Station 12',
            'billing_postcode' => '4100',
            'billing_city' => 'Seraing',
            'postcodes' => ['4000', '4020', '4030', '4100', '4101', '4102', '4400', '4420', '4430', '4460'],
            'status' => CompanyStatus::Trialing,
            'trial_ends_at' => now()->addDays(60),
        ]);

        User::factory()->create([
            'company_id' => $company->id,
            'name' => 'Jean Dupont',
            'email' => 'dupont@example.com',
            'phone' => '+32470123456',
        ]);

        User::factory()->create([
            'name' => 'Admin Rappelo',
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);

        foreach ([1, 2, 3, 4, 5] as $weekday) {
            $company->availabilityRules()->create(['weekday' => $weekday, 'start_time' => '08:00', 'end_time' => '17:00']);
        }
        $company->availabilityRules()->create(['weekday' => 6, 'start_time' => '09:00', 'end_time' => '12:00']);

        $leak = $company->serviceTypes()->create([
            'label' => 'Fuite d\'eau',
            'duration_minutes' => 60,
            'is_urgent_allowed' => true,
            'triage_questions' => ['L\'eau coule-t-elle encore ?', 'Avez-vous pu fermer le robinet principal ?'],
        ]);
        $blockage = $company->serviceTypes()->create([
            'label' => 'Débouchage',
            'duration_minutes' => 60,
            'is_urgent_allowed' => true,
            'triage_questions' => ['L\'eau remonte-t-elle ailleurs (douche, WC) ?'],
        ]);
        $heater = $company->serviceTypes()->create([
            'label' => 'Chauffe-eau, chaudière',
            'duration_minutes' => 90,
            'is_urgent_allowed' => true,
            'triage_questions' => ['Avez-vous encore de l\'eau chaude ?', 'La chaudière affiche-t-elle un code d\'erreur ?'],
        ]);
        $company->serviceTypes()->create([
            'label' => 'Installation, rénovation salle de bain',
            'duration_minutes' => 60,
            'is_urgent_allowed' => false,
            'triage_questions' => null,
        ]);

        $customer = fn (string $name, string $phone, string $postcode, string $address) => Customer::factory()->create([
            'company_id' => $company->id, 'name' => $name, 'phone' => $phone, 'postcode' => $postcode, 'address' => $address, 'email' => null,
        ]);

        Lead::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer('Marie Lambert', '+32478112233', '4100', 'Rue de la Station 12, Seraing')->id,
            'service_type_id' => $leak->id,
            'is_urgent' => true,
            'description' => 'Fuite sous l\'évier de la cuisine, ça goutte en continu depuis ce soir.',
            'triage_answers' => ['L\'eau coule-t-elle encore ?' => 'Oui', 'Avez-vous pu fermer le robinet principal ?' => 'Non'],
            'source' => LeadSource::Call,
            'created_at' => now()->subMinutes(25),
        ]);

        Lead::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer('Ahmed Benali', '+32496445566', '4020', 'Quai de la Dérivation 8, Liège')->id,
            'service_type_id' => $heater->id,
            'description' => 'Plus d\'eau chaude depuis hier, le chauffe-eau électrique fait un bruit bizarre.',
            'triage_answers' => ['Avez-vous encore de l\'eau chaude ?' => 'Non'],
            'source' => LeadSource::Google,
            'status' => LeadStatus::SlotsProposed,
            'created_at' => now()->subHours(5),
        ])->slotProposals()->createMany([
            ['starts_at' => now()->addDay()->setTime(10, 0), 'ends_at' => now()->addDay()->setTime(11, 30)],
            ['starts_at' => now()->addDays(2)->setTime(14, 0), 'ends_at' => now()->addDays(2)->setTime(15, 30)],
        ]);

        $confirmed = Lead::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer('Sophie Martin', '+32475778899', '4000', 'Boulevard d\'Avroy 50, Liège')->id,
            'service_type_id' => $blockage->id,
            'description' => 'Évier de la salle de bain bouché, l\'eau ne s\'écoule plus du tout.',
            'source' => LeadSource::Facebook,
            'status' => LeadStatus::Confirmed,
            'created_at' => now()->subDay(),
        ]);
        Appointment::factory()->create([
            'company_id' => $company->id,
            'lead_id' => $confirmed->id,
            'starts_at' => now()->addDays(3)->setTime(9, 0),
            'ends_at' => now()->addDays(3)->setTime(10, 0),
            'status' => AppointmentStatus::Confirmed,
        ]);

        Call::factory()->create([
            'company_id' => $company->id,
            'from_number' => '+3242345678',
            'from_type' => CallerType::Landline,
            'status' => CallStatus::NotTexted,
            'sms_sent_at' => null,
            'created_at' => now()->subHour(),
        ]);
        Call::factory()->create([
            'company_id' => $company->id,
            'from_number' => '+32471998877',
            'from_type' => CallerType::Mobile,
            'status' => CallStatus::Texted,
            'created_at' => now()->subMinutes(10),
        ]);

        $this->seedOtherArtisans();

        $this->call(TestNumbersSeeder::class);
    }

    /**
     * A paying artisan, one whose payment failed and three in trial, with a month of activity.
     * The two plumbers are the ones suggested when Plomberie Dupont declines a request.
     */
    private function seedOtherArtisans(): void
    {
        $artisans = [
            ['Électricité Martin', 'electricite-martin', CompanyStatus::Active, ['paid', 'paid', 'paid'], 'fr', 'BE0456789034', 'electricien'],
            ['Slotenmakerij Peeters', 'slotenmakerij-peeters', CompanyStatus::PastDue, ['paid', 'open'], 'nl', 'BE0567890161', 'serrurier'],
            ['Toitures Renard', 'toitures-renard', CompanyStatus::Trialing, [], 'fr', null, 'couvreur'],
            ['Sanitaire Lemaire', 'sanitaire-lemaire', CompanyStatus::Trialing, [], 'fr', null, 'plombier'],
            ['Chauffage Collard', 'chauffage-collard', CompanyStatus::Trialing, [], 'fr', null, 'plombier'],
        ];

        foreach ($artisans as [$name, $slug, $status, $invoiceStatuses, $locale, $vatNumber, $trade]) {
            $company = Company::factory()->create([
                'name' => $name,
                'slug' => $slug,
                'trade' => $trade,
                'status' => $status,
                'trial_ends_at' => $status === CompanyStatus::Trialing ? now()->addDays(40) : null,
                'grace_ends_at' => $status === CompanyStatus::PastDue ? now()->addDays(4) : null,
                'stripe_id' => $status === CompanyStatus::Trialing ? null : 'cus_demo_'.$slug,
                'sms_used_this_month' => fake()->numberBetween(10, 60),
                'locale' => $locale,
                'vat_number' => $vatNumber,
                'billing_address' => fake()->streetAddress(),
                'billing_postcode' => fake()->postcode(),
                'billing_city' => fake()->city(),
            ]);

            User::factory()->forCompany($company)->create(['name' => 'Gérant '.$name]);
            $company->serviceTypes()->createMany(TradeTemplates::serviceTypes($trade));

            foreach (range(1, 18) as $index) {
                $createdAt = now()->subDays(fake()->numberBetween(0, 29))->setTime(fake()->numberBetween(7, 19), fake()->numberBetween(0, 59));
                Lead::factory()->for($company)->create(['created_at' => $createdAt]);
                Call::factory()->for($company)->create(['created_at' => $createdAt->copy()->subMinutes(5)]);
            }

            foreach (array_reverse($invoiceStatuses) as $monthsAgo => $invoiceStatus) {
                $issuedAt = now()->subMonths($monthsAgo)->startOfMonth()->addDays(2);
                Invoice::factory()->for($company)->create([
                    'number' => 'RAP-'.$issuedAt->format('Ym').'-'.$company->id,
                    'status' => $invoiceStatus,
                    'issued_at' => $issuedAt,
                    'period_start' => $issuedAt,
                    'period_end' => $issuedAt->copy()->addMonth(),
                    'paid_at' => $invoiceStatus === 'paid' ? $issuedAt : null,
                    'pdf_url' => null,
                    'buyer_name' => $company->name,
                    'buyer_vat_number' => $vatNumber,
                    'buyer_address' => $company->billingAddressLines(),
                    'peppol_status' => match (true) {
                        $vatNumber === null => Invoice::PEPPOL_SKIPPED,
                        $monthsAgo === 0 && $invoiceStatus === 'open' => null,
                        default => Invoice::PEPPOL_SENT,
                    },
                    'peppol_sent_at' => $vatNumber === null ? null : $issuedAt,
                ]);
            }
        }
    }
}
