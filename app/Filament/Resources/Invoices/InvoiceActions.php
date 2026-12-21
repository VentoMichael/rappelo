<?php

namespace App\Filament\Resources\Invoices;

use App\Jobs\SendInvoiceToPeppol;
use App\Jobs\SyncCompanyBilling;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Notifications\Billing\InvoiceReminder;
use App\Services\Peppol\UblInvoice;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * What the admin can do with a subscription invoice.
 */
class InvoiceActions
{
    /**
     * E-mails the artisan a reminder with the payment link, and counts it.
     */
    public static function remind(Invoice $invoice): void
    {
        $invoice->company->notify(new InvoiceReminder($invoice));
        $invoice->update(['reminders_sent' => $invoice->reminders_sent + 1, 'last_reminder_at' => now()]);
        AuditLog::record('invoice.reminder_sent', $invoice->company, ['invoice' => $invoice->number]);
    }

    public static function sendReminder(): Action
    {
        return Action::make('sendReminder')
            ->label(__('Envoyer un rappel'))
            ->icon(Heroicon::OutlinedBellAlert)
            ->color('warning')
            ->visible(fn (Invoice $record): bool => $record->isPayable())
            ->requiresConfirmation()
            ->modalDescription(fn (Invoice $record): string => __('Un e-mail de rappel avec le lien de paiement part à :email.', ['email' => $record->company->email]))
            ->action(function (Invoice $record): void {
                self::remind($record);
                Notification::make()->title(__('Rappel envoyé'))->success()->send();
            });
    }

    public static function sendReminders(): BulkAction
    {
        return BulkAction::make('sendReminders')
            ->label(__('Envoyer un rappel'))
            ->icon(Heroicon::OutlinedBellAlert)
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription(__('Seules les factures à payer recevront un rappel. Les factures payées sont ignorées.'))
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                $payable = $records->filter(fn (Invoice $invoice): bool => $invoice->isPayable());
                $payable->each(fn (Invoice $invoice) => self::remind($invoice));

                Notification::make()
                    ->title(trans_choice(':count rappel envoyé|:count rappels envoyés', $payable->count(), ['count' => $payable->count()]))
                    ->success()
                    ->send();
            });
    }

    public static function sendToPeppol(): Action
    {
        return Action::make('sendToPeppol')
            ->label(__('Envoyer via Peppol'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->visible(fn (Invoice $record): bool => $record->status !== 'draft' && $record->peppol_status !== Invoice::PEPPOL_SENT)
            ->requiresConfirmation()
            ->action(function (Invoice $record): void {
                $record->update(['peppol_status' => Invoice::PEPPOL_QUEUED, 'peppol_error' => null]);
                SendInvoiceToPeppol::dispatch($record);
                Notification::make()->title(__('Envoi Peppol lancé'))->success()->send();
            });
    }

    public static function sendAllToPeppol(): BulkAction
    {
        return BulkAction::make('sendAllToPeppol')
            ->label(__('Envoyer via Peppol'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->requiresConfirmation()
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                $toSend = $records->filter(fn (Invoice $invoice): bool => $invoice->status !== 'draft' && $invoice->peppol_status !== Invoice::PEPPOL_SENT);
                $toSend->each(function (Invoice $invoice): void {
                    $invoice->update(['peppol_status' => Invoice::PEPPOL_QUEUED, 'peppol_error' => null]);
                    SendInvoiceToPeppol::dispatch($invoice);
                });

                Notification::make()->title(__(':count facture(s) envoyée(s) vers Peppol', ['count' => $toSend->count()]))->success()->send();
            });
    }

    public static function downloadUbl(): Action
    {
        return Action::make('downloadUbl')
            ->label(__('Fichier UBL'))
            ->icon(Heroicon::OutlinedCodeBracket)
            ->color('gray')
            ->action(function (Invoice $record): ?StreamedResponse {
                try {
                    $xml = app(UblInvoice::class)->build($record);
                } catch (Throwable $exception) {
                    Notification::make()->title(__('UBL impossible'))->body($exception->getMessage())->danger()->send();

                    return null;
                }

                return response()->streamDownload(fn () => print ($xml), ($record->number ?? $record->provider_invoice_id).'.xml', ['Content-Type' => 'application/xml']);
            });
    }

    public static function syncFromProvider(): Action
    {
        return Action::make('syncFromProvider')
            ->label(__('Actualiser depuis Stripe'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->action(function (Invoice $record): void {
                SyncCompanyBilling::dispatchSync($record->company);
                Notification::make()->title(__('Facture actualisée'))->success()->send();
            });
    }
}
