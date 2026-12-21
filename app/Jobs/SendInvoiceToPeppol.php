<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Services\Peppol\PeppolFailed;
use App\Services\Peppol\PeppolGateway;
use App\Services\Peppol\UblInvoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Builds the UBL file of one invoice and hands it to the Peppol access point.
 * A buyer without a Belgian VAT number is skipped; any other problem is kept
 * on the invoice so the admin can fix it and send again.
 */
class SendInvoiceToPeppol implements ShouldQueue
{
    use Queueable;

    public function __construct(public Invoice $invoice) {}

    public function handle(UblInvoice $ubl, PeppolGateway $peppol): void
    {
        $invoice = $this->invoice;

        if ($invoice->peppol_status === Invoice::PEPPOL_SENT) {
            return;
        }

        if (UblInvoice::enterpriseNumber($invoice->buyer_vat_number) === null) {
            $invoice->update(['peppol_status' => Invoice::PEPPOL_SKIPPED, 'peppol_error' => __('L\'artisan n\'a pas de numéro de TVA belge.')]);

            return;
        }

        try {
            $documentId = $peppol->send($ubl->build($invoice), (string) ($invoice->number ?? $invoice->provider_invoice_id));
        } catch (PeppolFailed $exception) {
            $invoice->update(['peppol_status' => Invoice::PEPPOL_FAILED, 'peppol_error' => $exception->getMessage()]);
            AuditLog::record('invoice.peppol_failed', $invoice->company, ['invoice' => $invoice->number, 'error' => $exception->getMessage()]);

            return;
        }

        $invoice->update([
            'peppol_status' => Invoice::PEPPOL_SENT,
            'peppol_document_id' => $documentId,
            'peppol_sent_at' => now(),
            'peppol_error' => null,
        ]);
        AuditLog::record('invoice.peppol_sent', $invoice->company, ['invoice' => $invoice->number, 'gateway' => $peppol->name()]);
    }
}
