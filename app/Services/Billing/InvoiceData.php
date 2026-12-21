<?php

namespace App\Services\Billing;

use Carbon\CarbonImmutable;

/**
 * One invoice as the payment provider describes it. Amounts in cents.
 */
class InvoiceData
{
    public function __construct(
        public readonly string $providerInvoiceId,
        public readonly ?string $number,
        public readonly string $status,
        public readonly int $amountExclVat,
        public readonly int $vat,
        public readonly int $amountInclVat,
        public readonly string $currency,
        public readonly ?CarbonImmutable $periodStart,
        public readonly ?CarbonImmutable $periodEnd,
        public readonly ?CarbonImmutable $issuedAt,
        public readonly ?CarbonImmutable $paidAt,
        public readonly ?string $pdfUrl,
        public readonly ?string $hostedInvoiceUrl = null,
        public readonly ?string $buyerName = null,
        public readonly ?string $buyerVatNumber = null,
        /** @var array{line1?: string|null, line2?: string|null, postcode?: string|null, city?: string|null, country?: string|null}|null */
        public readonly ?array $buyerAddress = null,
    ) {}
}
