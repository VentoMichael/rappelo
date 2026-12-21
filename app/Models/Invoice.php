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
 * @property Carbon|null $issued_at
 * @property Carbon|null $paid_at
 * @property Carbon|null $synced_at
 * @property-read Company $company
 */
#[Fillable([
    'company_id', 'number', 'period_start', 'period_end', 'amount_excl_vat', 'vat', 'amount_incl_vat',
    'currency', 'status', 'provider', 'provider_invoice_id', 'peppol_status', 'pdf_url', 'issued_at', 'paid_at', 'synced_at',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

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
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function formattedTotal(): string
    {
        return (string) Number::currency($this->amount_incl_vat / 100, strtoupper($this->currency), 'fr_BE');
    }
}
