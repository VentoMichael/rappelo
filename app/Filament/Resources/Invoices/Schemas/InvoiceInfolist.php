<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Models\Invoice;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make(__('Facture'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('number')->label(__('Numéro'))->placeholder('—'),
                        TextEntry::make('status')->label(__('Statut'))->badge()->formatStateUsing(fn (Invoice $record): string => $record->statusLabel()),
                        TextEntry::make('issued_at')->label(__('Émise le'))->date('d/m/Y'),
                        TextEntry::make('paid_at')->label(__('Payée le'))->date('d/m/Y')->placeholder('—'),
                        TextEntry::make('period_start')->label(__('Période'))
                            ->formatStateUsing(fn (Invoice $record): string => $record->period_start?->format('d/m/Y').' → '.$record->period_end?->format('d/m/Y')),
                        TextEntry::make('provider_invoice_id')->label(__('Référence Stripe'))->copyable()
                            ->url(fn (Invoice $record): ?string => $record->providerUrl(), shouldOpenInNewTab: true),
                        TextEntry::make('amount_excl_vat')->label(__('HTVA'))->money('EUR', divideBy: 100),
                        TextEntry::make('vat')->label(__('TVA'))->money('EUR', divideBy: 100),
                        TextEntry::make('amount_incl_vat')->label(__('TVAC'))->money('EUR', divideBy: 100),
                        TextEntry::make('reminders_sent')->label(__('Rappels envoyés'))
                            ->formatStateUsing(fn (Invoice $record): string => $record->reminders_sent === 0 ? '0' : $record->reminders_sent.' ('.$record->last_reminder_at?->format('d/m/Y').')'),
                    ]),
                Section::make(__('Client facturé'))
                    ->schema([
                        TextEntry::make('buyer_name')->label(__('Nom'))->placeholder(fn (Invoice $record): string => $record->company->name),
                        TextEntry::make('buyer_vat_number')->label(__('N° TVA'))->placeholder(__('Non communiqué')),
                        TextEntry::make('buyer_address')->label(__('Adresse'))
                            ->formatStateUsing(fn (Invoice $record): string => collect($record->buyer_address ?? [])->only(['line1', 'line2', 'postcode', 'city', 'country'])->filter()->implode(', '))
                            ->placeholder('—'),
                    ]),
                Section::make('Peppol')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('peppol_status')->label(__('Statut'))->badge()->formatStateUsing(fn (Invoice $record): string => $record->peppolLabel())->placeholder('—'),
                        TextEntry::make('peppol_sent_at')->label(__('Envoyée le'))->dateTime('d/m/Y H:i')->placeholder('—'),
                        TextEntry::make('peppol_document_id')->label(__('Référence'))->placeholder('—'),
                        TextEntry::make('peppol_error')->label(__('Erreur'))->columnSpanFull()->placeholder('—')->color('danger'),
                    ]),
            ]);
    }
}
