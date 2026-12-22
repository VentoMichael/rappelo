<?php

use App\Enums\CompanyStatus;
use App\Enums\MessageStatus;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Widgets\ActivityChart;
use App\Filament\Widgets\StatsOverview;
use App\Models\Call;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\MessageLog;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    config(['cashier.secret' => null, 'rappelo.billing.monthly_price' => 29.90]);
    $this->actingAs(User::factory()->create(['is_admin' => true]));
});

test('the dashboard counts paying artisans and the real cost of the SMS', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::Active]);
    Company::factory()->create(['status' => CompanyStatus::PastDue]);
    MessageLog::factory()->for($company)->count(2)->create(['cost' => 0.08]);
    MessageLog::factory()->for($company)->create(['status' => MessageStatus::Failed, 'cost' => null]);

    Livewire::test(StatsOverview::class)
        ->assertSee('59,80')
        ->assertSee('1 abonné · 1 en retard de paiement')
        ->assertSee('0,16')
        ->assertSee('2 SMS envoyés');
});

test('the activity chart places each request and call on its day', function () {
    $this->travelTo('2026-12-15 12:00:00');
    $company = Company::factory()->create();
    Lead::factory()->for($company)->count(2)->create();
    Lead::factory()->for($company)->create(['created_at' => now()->subDays(40)]);
    Call::factory()->for($company)->create(['created_at' => now()->subDays(29)]);

    $data = (fn (): array => $this->getData())->call(new ActivityChart);

    expect($data['labels'])->toHaveCount(30)
        ->and($data['labels'][29])->toBe('15/12')
        ->and($data['datasets'][0]['data'][29])->toBe(2)
        ->and(array_sum($data['datasets'][0]['data']))->toBe(2)
        ->and($data['datasets'][1]['data'][0])->toBe(1);
});

test('the accountant\'s export follows the filters and keeps negative amounts as numbers', function () {
    Invoice::factory()->create(['number' => 'RAP-0001', 'status' => 'paid']);
    Invoice::factory()->create(['number' => 'RAP-0002', 'status' => 'open', 'paid_at' => null, 'amount_incl_vat' => -3509]);

    $response = Livewire::test(ListInvoices::class)
        ->searchTable('RAP-0002')
        ->callAction('export')
        ->assertFileDownloaded();

    expect(base64_decode(data_get($response->effects, 'download.content')))
        ->toContain('RAP-0002', ';-35,09;')
        ->not->toContain('RAP-0001');
});

test('the invoice details show who is billed', function () {
    $invoice = Invoice::factory()->create([
        'buyer_name' => 'Plomberie Dupont SRL',
        'buyer_vat_number' => 'BE0403170701',
        'buyer_address' => ['line1' => 'Rue du Test 1', 'postcode' => '4000', 'city' => 'Liège'],
    ]);

    Livewire::test(ListInvoices::class)
        ->mountAction(TestAction::make('view')->table($invoice))
        ->assertMountedActionModalSee(['Plomberie Dupont SRL', 'BE0403170701', 'Rue du Test 1, 4000, Liège', $invoice->provider_invoice_id]);
});
