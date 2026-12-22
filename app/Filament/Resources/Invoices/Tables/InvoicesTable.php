<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Filament\Resources\Invoices\InvoiceActions;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('issued_at', 'desc')
            ->emptyStateHeading(__('Aucune facture'))
            ->emptyStateDescription(__('Les factures arrivent de Stripe automatiquement. Cliquez sur « Synchroniser maintenant » pour les relire.'))
            ->columns([
                TextColumn::make('number')->label(__('Numéro'))->searchable()->placeholder('—'),
                TextColumn::make('company.name')->label(__('Artisan'))->searchable()->sortable(),
                TextColumn::make('issued_at')->label(__('Émise le'))->date('d/m/Y')->sortable(),
                TextColumn::make('period_start')
                    ->label(__('Période'))
                    ->formatStateUsing(fn (Invoice $record): string => $record->period_start?->format('d/m').' → '.$record->period_end?->format('d/m/Y'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('amount_excl_vat')->label(__('HTVA'))->money('EUR', divideBy: 100)
                    ->summarize(Sum::make()->label(__('Total HTVA'))->money('EUR', divideBy: 100))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('vat')->label(__('TVA'))->money('EUR', divideBy: 100)
                    ->summarize(Sum::make()->label(__('Total TVA'))->money('EUR', divideBy: 100))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('amount_incl_vat')->label(__('TVAC'))->money('EUR', divideBy: 100)
                    ->summarize(Sum::make()->label(__('Total TVAC'))->money('EUR', divideBy: 100)),
                TextColumn::make('status')
                    ->label(__('Statut'))
                    ->badge()
                    ->formatStateUsing(fn (Invoice $record): string => $record->statusLabel())
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'open' => 'warning',
                        'uncollectible' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('reminders_sent')
                    ->label(__('Rappels'))
                    ->formatStateUsing(fn (Invoice $record): string => $record->reminders_sent > 0 ? $record->reminders_sent.' · '.$record->last_reminder_at?->format('d/m') : '—')
                    ->sortable(),
                TextColumn::make('peppol_status')
                    ->label('Peppol')
                    ->badge()
                    ->formatStateUsing(fn (Invoice $record): string => $record->peppolLabel())
                    ->color(fn (?string $state): string => match ($state) {
                        Invoice::PEPPOL_SENT => 'success',
                        Invoice::PEPPOL_FAILED => 'danger',
                        Invoice::PEPPOL_QUEUED => 'info',
                        default => 'gray',
                    })
                    ->tooltip(fn (Invoice $record): ?string => $record->peppol_error)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Statut'))->options(fn (): array => array_map('__', Invoice::STATUS_LABELS)),
                Filter::make('payable')
                    ->label(__('À relancer (non payées)'))
                    ->query(fn (Builder $query): Builder => $query->whereIn('status', ['open', 'uncollectible'])),
                SelectFilter::make('peppol_status')->label('Peppol')->options(fn (): array => array_map('__', Invoice::PEPPOL_LABELS)),
                SelectFilter::make('company')->label(__('Artisan'))->relationship('company', 'name')->searchable(),
                Filter::make('period')
                    ->form([
                        DatePicker::make('from')->label(__('Émises depuis le')),
                        DatePicker::make('until')->label(__('Jusqu\'au')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('issued_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('issued_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make()->label(__('Détails')),
                InvoiceActions::sendReminder(),
                ActionGroup::make([
                    Action::make('pdf')
                        ->label('PDF')
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->visible(fn (Invoice $record): bool => filled($record->pdf_url))
                        ->url(fn (Invoice $record): ?string => $record->pdf_url)
                        ->openUrlInNewTab(),
                    Action::make('paymentPage')
                        ->label(__('Page de paiement'))
                        ->icon(Heroicon::OutlinedCreditCard)
                        ->visible(fn (Invoice $record): bool => filled($record->hosted_invoice_url))
                        ->url(fn (Invoice $record): ?string => $record->hosted_invoice_url)
                        ->openUrlInNewTab(),
                    Action::make('stripe')
                        ->label(__('Ouvrir dans Stripe'))
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->visible(fn (Invoice $record): bool => $record->providerUrl() !== null)
                        ->url(fn (Invoice $record): ?string => $record->providerUrl())
                        ->openUrlInNewTab(),
                    InvoiceActions::sendToPeppol(),
                    InvoiceActions::downloadUbl(),
                    InvoiceActions::syncFromProvider(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    InvoiceActions::sendReminders(),
                    InvoiceActions::sendAllToPeppol(),
                ])->label(__('Pour la sélection')),
            ]);
    }
}
