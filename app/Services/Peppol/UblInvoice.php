<?php

namespace App\Services\Peppol;

use App\Models\Invoice;
use XMLWriter;

/**
 * Turns one subscription invoice into a UBL 2.1 file following Peppol BIS
 * Billing 3.0, the format Belgian B2B e-invoices must use.
 * Parties are addressed by their Belgian enterprise number (scheme 0208).
 */
class UblInvoice
{
    public const CUSTOMIZATION_ID = 'urn:cen.eu:en16931:2017#compliant#urn:fdc:peppol.eu:2017:poacc:billing:3.0';

    public const PROFILE_ID = 'urn:fdc:peppol.eu:2017:poacc:billing:01:1.0';

    public const ENTERPRISE_SCHEME = '0208';

    /**
     * @throws PeppolFailed when the seller or the buyer has no Belgian VAT number.
     */
    public function build(Invoice $invoice): string
    {
        $seller = config('rappelo.peppol.seller');
        $sellerNumber = self::enterpriseNumber($seller['vat_number'] ?? null);
        $buyerNumber = self::enterpriseNumber($invoice->buyer_vat_number);

        if ($sellerNumber === null) {
            throw new PeppolFailed('Numéro de TVA de Rappelo manquant (RAPPELO_SELLER_VAT).');
        }

        if ($buyerNumber === null) {
            throw new PeppolFailed('L\'artisan n\'a pas de numéro de TVA belge.');
        }

        $currency = strtoupper($invoice->currency);
        $percent = $invoice->amount_excl_vat > 0 ? round($invoice->vat / $invoice->amount_excl_vat * 100) : 0.0;
        $taxCategory = $invoice->vat > 0 ? 'S' : 'Z';
        $isPaid = $invoice->status === 'paid';
        $issueDate = ($invoice->issued_at ?? now())->toDateString();

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('Invoice');
        $xml->writeAttribute('xmlns', 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2');
        $xml->writeAttribute('xmlns:cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $xml->writeAttribute('xmlns:cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');

        $xml->writeElement('cbc:CustomizationID', self::CUSTOMIZATION_ID);
        $xml->writeElement('cbc:ProfileID', self::PROFILE_ID);
        $xml->writeElement('cbc:ID', $invoice->number ?? $invoice->provider_invoice_id);
        $xml->writeElement('cbc:IssueDate', $issueDate);
        $xml->writeElement('cbc:DueDate', ($invoice->issued_at ?? now())->copy()->addDays(14)->toDateString());
        $xml->writeElement('cbc:InvoiceTypeCode', '380');
        $xml->writeElement('cbc:DocumentCurrencyCode', $currency);
        $xml->writeElement('cbc:BuyerReference', 'RAPPELO-'.$invoice->company_id);

        if ($invoice->period_start !== null && $invoice->period_end !== null) {
            $xml->startElement('cac:InvoicePeriod');
            $xml->writeElement('cbc:StartDate', $invoice->period_start->toDateString());
            $xml->writeElement('cbc:EndDate', $invoice->period_end->toDateString());
            $xml->endElement();
        }

        $xml->startElement('cac:AccountingSupplierParty');
        $this->party($xml, $sellerNumber, (string) $seller['name'], [
            'line1' => $seller['address'] ?? null,
            'postcode' => $seller['postcode'] ?? null,
            'city' => $seller['city'] ?? null,
            'country' => 'BE',
        ], $seller['email'] ?? null);
        $xml->endElement();

        $xml->startElement('cac:AccountingCustomerParty');
        $this->party($xml, $buyerNumber, (string) ($invoice->buyer_name ?? $invoice->company->name), $invoice->buyer_address ?? [], $invoice->company->email);
        $xml->endElement();

        if (filled($seller['iban'] ?? null)) {
            $xml->startElement('cac:PaymentMeans');
            $xml->writeElement('cbc:PaymentMeansCode', '58');
            $xml->writeElement('cbc:PaymentID', $invoice->number ?? $invoice->provider_invoice_id);
            $xml->startElement('cac:PayeeFinancialAccount');
            $xml->writeElement('cbc:ID', str_replace(' ', '', (string) $seller['iban']));
            $xml->endElement();
            $xml->endElement();
        }

        $xml->startElement('cac:PaymentTerms');
        $xml->writeElement('cbc:Note', $isPaid ? 'Payée par carte (Stripe).' : 'Paiement par carte ou domiciliation via Stripe.');
        $xml->endElement();

        $xml->startElement('cac:TaxTotal');
        $this->amount($xml, 'cbc:TaxAmount', $invoice->vat, $currency);
        $xml->startElement('cac:TaxSubtotal');
        $this->amount($xml, 'cbc:TaxableAmount', $invoice->amount_excl_vat, $currency);
        $this->amount($xml, 'cbc:TaxAmount', $invoice->vat, $currency);
        $this->taxCategory($xml, 'cac:TaxCategory', $taxCategory, $percent);
        $xml->endElement();
        $xml->endElement();

        $xml->startElement('cac:LegalMonetaryTotal');
        $this->amount($xml, 'cbc:LineExtensionAmount', $invoice->amount_excl_vat, $currency);
        $this->amount($xml, 'cbc:TaxExclusiveAmount', $invoice->amount_excl_vat, $currency);
        $this->amount($xml, 'cbc:TaxInclusiveAmount', $invoice->amount_incl_vat, $currency);
        $this->amount($xml, 'cbc:PrepaidAmount', $isPaid ? $invoice->amount_incl_vat : 0, $currency);
        $this->amount($xml, 'cbc:PayableAmount', $isPaid ? 0 : $invoice->amount_incl_vat, $currency);
        $xml->endElement();

        $xml->startElement('cac:InvoiceLine');
        $xml->writeElement('cbc:ID', '1');
        $xml->startElement('cbc:InvoicedQuantity');
        $xml->writeAttribute('unitCode', 'C62');
        $xml->text('1');
        $xml->endElement();
        $this->amount($xml, 'cbc:LineExtensionAmount', $invoice->amount_excl_vat, $currency);
        $xml->startElement('cac:Item');
        $xml->writeElement('cbc:Name', 'Abonnement Rappelo');
        $this->taxCategory($xml, 'cac:ClassifiedTaxCategory', $taxCategory, $percent);
        $xml->endElement();
        $xml->startElement('cac:Price');
        $this->amount($xml, 'cbc:PriceAmount', $invoice->amount_excl_vat, $currency);
        $xml->endElement();
        $xml->endElement();

        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    /**
     * "BE 0123.456.749" or "0123456749" → "0123456749", checking the
     * mod-97 control digits of Belgian enterprise numbers.
     */
    public static function enterpriseNumber(?string $vatNumber): ?string
    {
        $normalized = strtoupper(preg_replace('/[\s.\-]/', '', (string) $vatNumber) ?? '');

        if (str_starts_with($normalized, 'BE')) {
            $normalized = substr($normalized, 2);
        }

        if (preg_match('/^[01]\d{9}$/', $normalized) !== 1) {
            return null;
        }

        return 97 - ((int) substr($normalized, 0, 8) % 97) === (int) substr($normalized, 8) ? $normalized : null;
    }

    /**
     * @param  array{line1?: string|null, line2?: string|null, postcode?: string|null, city?: string|null, country?: string|null}  $address
     */
    private function party(XMLWriter $xml, string $enterpriseNumber, string $name, array $address, ?string $email): void
    {
        $xml->startElement('cac:Party');

        $xml->startElement('cbc:EndpointID');
        $xml->writeAttribute('schemeID', self::ENTERPRISE_SCHEME);
        $xml->text($enterpriseNumber);
        $xml->endElement();

        $xml->startElement('cac:PartyName');
        $xml->writeElement('cbc:Name', $name);
        $xml->endElement();

        $xml->startElement('cac:PostalAddress');
        if (filled($address['line1'] ?? null)) {
            $xml->writeElement('cbc:StreetName', (string) $address['line1']);
        }
        if (filled($address['line2'] ?? null)) {
            $xml->writeElement('cbc:AdditionalStreetName', (string) $address['line2']);
        }
        if (filled($address['city'] ?? null)) {
            $xml->writeElement('cbc:CityName', (string) $address['city']);
        }
        if (filled($address['postcode'] ?? null)) {
            $xml->writeElement('cbc:PostalZone', (string) $address['postcode']);
        }
        $xml->startElement('cac:Country');
        $xml->writeElement('cbc:IdentificationCode', strtoupper((string) ($address['country'] ?? 'BE')));
        $xml->endElement();
        $xml->endElement();

        $xml->startElement('cac:PartyTaxScheme');
        $xml->writeElement('cbc:CompanyID', 'BE'.$enterpriseNumber);
        $xml->startElement('cac:TaxScheme');
        $xml->writeElement('cbc:ID', 'VAT');
        $xml->endElement();
        $xml->endElement();

        $xml->startElement('cac:PartyLegalEntity');
        $xml->writeElement('cbc:RegistrationName', $name);
        $xml->startElement('cbc:CompanyID');
        $xml->writeAttribute('schemeID', self::ENTERPRISE_SCHEME);
        $xml->text($enterpriseNumber);
        $xml->endElement();
        $xml->endElement();

        if (filled($email)) {
            $xml->startElement('cac:Contact');
            $xml->writeElement('cbc:ElectronicMail', (string) $email);
            $xml->endElement();
        }

        $xml->endElement();
    }

    private function amount(XMLWriter $xml, string $element, int $cents, string $currency): void
    {
        $xml->startElement($element);
        $xml->writeAttribute('currencyID', $currency);
        $xml->text(number_format($cents / 100, 2, '.', ''));
        $xml->endElement();
    }

    private function taxCategory(XMLWriter $xml, string $element, string $category, float $percent): void
    {
        $xml->startElement($element);
        $xml->writeElement('cbc:ID', $category);
        $xml->writeElement('cbc:Percent', (string) (int) $percent);
        $xml->startElement('cac:TaxScheme');
        $xml->writeElement('cbc:ID', 'VAT');
        $xml->endElement();
        $xml->endElement();
    }
}
