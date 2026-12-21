<?php

namespace App\Models;

use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * Our own copy of the invoices issued to artisans, synced from the payment
 * provider. Amounts are in cents. Invoices are kept after an artisan leaves:
 * they are accounting records.
 *
 * @property int $id
 * @property int $company_id
 * @property string|null $number
 * @property Carbon|null $period_start
 * @property Carbon|null $period_end
 * @property int $amount_excl_vat
 * @property int $vat
 * @property int $amount_incl_vat
 * @property string $currency
 * @property string $status
 * @property string $provider
 * @property string $provider_invoice_id
 * @property string|null $peppol_status
 * @property string|null $pdf_url
 * @property string|null $hosted_invoice_url
 * @property string|null $buyer_name
 * @property string|null $buyer_vat_number
 * @property array{line1?: string|null, line2?: string|null, postcode?: string|null, city?: string|null, country?: string|null}|null $buyer_address
 * @property int $reminders_sent
 * @property Carbon|null $last_reminder_at
 * @property string|null $peppol_document_id
 * @property Carbon|null $peppol_sent_at
 * @property string|null $peppol_error
 * @property Carbon|null $issued_at
 * @property Carbon|null $paid_at
 * @property Carbon|null $synced_at
 * @property-read Company $company
 */
#[Fillable([
    'company_id', 'number', 'period_start', 'period_end', 'amount_excl_vat', 'vat', 'amount_incl_vat',
    'currency', 'status', 'provider', 'provider_invoice_id', 'peppol_status', 'pdf_url', 'issued_at', 'paid_at', 'synced_at',
    'hosted_invoice_url', 'buyer_name', 'buyer_vat_number', 'buyer_address', 'reminders_sent', 'last_reminder_at',
    'peppol_document_id', 'peppol_sent_at', 'peppol_error',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    public const PEPPOL_QUEUED = 'queued';

    public const PEPPOL_SENT = 'sent';

    public const PEPPOL_FAILED = 'failed';

    /** The buyer has no Belgian VAT number: the invoice cannot go through Peppol. */
    public const PEPPOL_SKIPPED = 'skipped';

    public const PEPPOL_LABELS = [
        self::PEPPOL_QUEUED => 'En cours',
        self::PEPPOL_SENT => 'Envoyée',
        self::PEPPOL_FAILED => 'Échec',
        self::PEPPOL_SKIPPED => 'Sans TVA',
    ];

    public const STATUS_LABELS = [
        'draft' => 'Brouillon',
        'open' => 'À payer',
        'paid' => 'Payée',
        'uncollectible' => 'Impayée',
        'void' => 'Annulée',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
            'synced_at' => 'datetime',
            'buyer_address' => 'array',
            'last_reminder_at' => 'datetime',
            'peppol_sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function statusLabel(): string
    {
        return __(self::STATUS_LABELS[$this->status] ?? $this->status);
    }

    public function peppolLabel(): string
    {
        return $this->peppol_status === null ? '—' : __(self::PEPPOL_LABELS[$this->peppol_status] ?? $this->peppol_status);
    }

    /**
     * Issued and not paid yet: a reminder makes sense.
     */
    public function isPayable(): bool
    {
        return in_array($this->status, ['open', 'uncollectible'], true);
    }

    /**
     * Issued (no longer a draft or cancelled) and never handed to Peppol.
     */
    public function awaitsPeppol(): bool
    {
        return in_array($this->status, ['open', 'paid', 'uncollectible'], true) && $this->peppol_status === null;
    }

    public function providerUrl(): ?string
    {
        return $this->provider === 'stripe' ? 'https://dashboard.stripe.com/invoices/'.$this->provider_invoice_id : null;
    }

    public function formattedTotal(): string
    {
        return (string) Number::currency($this->amount_incl_vat / 100, strtoupper($this->currency), 'fr_BE');
    }
}
