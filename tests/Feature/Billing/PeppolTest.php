<?php

use App\Jobs\SendInvoiceToPeppol;
use App\Jobs\SyncCompanyBilling;
use App\Models\Company;
use App\Models\Invoice;
use App\Services\Billing\BillingProvider;
use App\Services\Peppol\UblInvoice;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakeBillingProvider;

beforeEach(function () {
    config([
        'rappelo.peppol.seller' => [
            'name' => 'Rappelo SRL', 'vat_number' => 'BE0999888767', 'address' => 'Rue Haute 1', 'postcode' => '4000',
            'city' => 'Liège', 'email' => 'factures@rappelo.test', 'iban' => 'BE68 5390 0754 7034',
        ],
    ]);
});

function peppolInvoice(array $attributes = []): Invoice
{
    return Invoice::factory()->for(Company::factory()->create(['name' => 'Plomberie Dupont']))->create([
        'number' => 'RAP-0042',
        'status' => 'paid',
        'amount_excl_vat' => 2900,
        'vat' => 609,
        'amount_incl_vat' => 3509,
        'buyer_name' => 'Plomberie Dupont SRL',
        'buyer_vat_number' => 'BE 0123.456.749',
        'buyer_address' => ['line1' => 'Rue de la Station 12', 'postcode' => '4100', 'city' => 'Seraing', 'country' => 'BE'],
        'peppol_status' => null,
        ...$attributes,
    ]);
}

test('enterprise numbers are read from Belgian VAT numbers', function (?string $vat, ?string $expected) {
    expect(UblInvoice::enterpriseNumber($vat))->toBe($expected);
})->with([
    ['BE0123456749', '0123456749'],
    ['be 0123.456.749', '0123456749'],
    ['0123456749', '0123456749'],
    ['FR12345678901', null],
    ['BE123', null],
    ['BE0123456748', null],
    [null, null],
]);

test('an invoice becomes a Peppol BIS 3.0 UBL file', function () {
    $xml = simplexml_load_string(app(UblInvoice::class)->build(peppolInvoice()));
    $xml->registerXPathNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
    $xml->registerXPathNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
    $value = fn (string $path): string => (string) ($xml->xpath($path)[0] ?? '');

    expect($value('/*/cbc:CustomizationID'))->toBe(UblInvoice::CUSTOMIZATION_ID)
        ->and($value('/*/cbc:ID'))->toBe('RAP-0042')
        ->and($value('/*/cbc:BuyerReference'))->not->toBe('')
        ->and($value('//cac:AccountingSupplierParty//cbc:EndpointID'))->toBe('0999888767')
        ->and($value('//cac:AccountingCustomerParty//cbc:EndpointID'))->toBe('0123456749')
        ->and($value('//cac:AccountingCustomerParty//cbc:RegistrationName'))->toBe('Plomberie Dupont SRL')
        ->and($value('//cac:TaxTotal/cbc:TaxAmount'))->toBe('6.09')
        ->and($value('//cac:TaxSubtotal/cac:TaxCategory/cbc:Percent'))->toBe('21')
        ->and($value('//cac:LegalMonetaryTotal/cbc:TaxInclusiveAmount'))->toBe('35.09')
        ->and($value('//cac:LegalMonetaryTotal/cbc:PayableAmount'))->toBe('0.00')
        ->and($value('//cac:PayeeFinancialAccount/cbc:ID'))->toBe('BE68539007547034');
});

test('an unpaid invoice is fully payable in the UBL file', function () {
    $xml = app(UblInvoice::class)->build(peppolInvoice(['status' => 'open', 'paid_at' => null]));

    expect($xml)->toContain('<cbc:PayableAmount currencyID="EUR">35.09</cbc:PayableAmount>');
});

test('the invoice is sent through Billit with its UBL file', function () {
    config(['rappelo.peppol.driver' => 'billit', 'rappelo.peppol.billit.api_key' => 'secret-key', 'rappelo.peppol.billit.party_id' => '42']);
    Http::fake(['api.sandbox.billit.be/v1/peppol/sendxml' => Http::response(['InboxItemID' => 9876])]);
    $invoice = peppolInvoice();

    SendInvoiceToPeppol::dispatchSync($invoice);

    expect($invoice->refresh()->peppol_status)->toBe(Invoice::PEPPOL_SENT)
        ->and($invoice->peppol_document_id)->toBe('9876')
        ->and($invoice->peppol_sent_at)->not->toBeNull();
    Http::assertSent(fn (HttpRequest $request): bool => $request->hasHeader('ApiKey', 'secret-key')
        && $request->hasHeader('PartyID', '42')
        && str_contains($request['XML'], '<cbc:ID>RAP-0042</cbc:ID>'));
});

test('a refusal from Billit is kept on the invoice', function () {
    config(['rappelo.peppol.driver' => 'billit', 'rappelo.peppol.billit.api_key' => 'secret-key', 'rappelo.peppol.billit.party_id' => '42']);
    Http::fake(['*' => Http::response(['Code' => 'TheCustomerDoesNotSupportPeppolForType_0', 'Description' => 'Le client ne reçoit pas Peppol'], 400)]);
    $invoice = peppolInvoice();

    SendInvoiceToPeppol::dispatchSync($invoice);

    expect($invoice->refresh()->peppol_status)->toBe(Invoice::PEPPOL_FAILED)
        ->and($invoice->peppol_error)->toContain('Le client ne reçoit pas Peppol');
});

test('an artisan without Belgian VAT number is skipped', function () {
    Http::fake();
    $invoice = peppolInvoice(['buyer_vat_number' => null]);

    SendInvoiceToPeppol::dispatchSync($invoice);

    expect($invoice->refresh()->peppol_status)->toBe(Invoice::PEPPOL_SKIPPED);
    Http::assertNothingSent();
});

test('the demo driver keeps the UBL file without sending it', function () {
    Storage::fake('local');
    $invoice = peppolInvoice();

    SendInvoiceToPeppol::dispatchSync($invoice);

    expect($invoice->refresh()->peppol_status)->toBe(Invoice::PEPPOL_SENT);
    Storage::disk('local')->assertExists('peppol/rap-0042.xml');
});

test('issued invoices from Stripe are queued for Peppol, drafts are not', function () {
    Queue::fake([SendInvoiceToPeppol::class]);
    $billing = new FakeBillingProvider;
    $billing->invoices = [FakeBillingProvider::invoice('in_draft', 'draft'), FakeBillingProvider::invoice('in_open', 'open')];
    $this->app->instance(BillingProvider::class, $billing);

    SyncCompanyBilling::dispatchSync(Company::factory()->create(['vat_number' => 'BE0123456749']));

    Queue::assertPushed(SendInvoiceToPeppol::class, 1);
    Queue::assertPushed(SendInvoiceToPeppol::class, fn (SendInvoiceToPeppol $job): bool => $job->invoice->provider_invoice_id === 'in_open');
    expect(Invoice::query()->where('provider_invoice_id', 'in_open')->sole()->buyer_vat_number)->toBe('BE0123456749');
});
