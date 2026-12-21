<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')
                ->label(__('Synchroniser maintenant'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (): void {
                    Artisan::queue('billing:sync');
                    Notification::make()->title(__('Synchronisation lancée en arrière-plan'))->success()->send();
                }),
            Action::make('export')
                ->label(__('Exporter pour la comptabilité'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn (): StreamedResponse => $this->exportCsv()),
        ];
    }

    /**
     * Exports the invoices matching the current filters, for the accountant.
     */
    protected function exportCsv(): StreamedResponse
    {
        /** @var Builder<Invoice> $query */
        $query = $this->getFilteredSortedTableQuery();

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                __('Numéro'),
                __('Artisan'),
                __('Émise le'),
                __('Début'),
                __('Fin'),
                __('HTVA'),
                __('TVA'),
                __('TVAC'),
                __('Devise'),
                __('Statut'),
                __('Payée le'),
            ], ';');

            $query->with('company')->lazy()->each(function (Invoice $invoice) use ($output): void {
                fputcsv($output, [
                    $invoice->number,
                    $invoice->company->name,
                    $invoice->issued_at?->format('d/m/Y'),
                    $invoice->period_start?->format('d/m/Y'),
                    $invoice->period_end?->format('d/m/Y'),
                    number_format($invoice->amount_excl_vat / 100, 2, ',', ''),
                    number_format($invoice->vat / 100, 2, ',', ''),
                    number_format($invoice->amount_incl_vat / 100, 2, ',', ''),
                    strtoupper($invoice->currency),
                    $invoice->statusLabel(),
                    $invoice->paid_at?->format('d/m/Y'),
                ], ';');
            });

            fclose($output);
        }, __('factures').'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
