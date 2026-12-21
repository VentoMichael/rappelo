<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Models\Invoice;
use Filament\Actions\Action;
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
            ->columns([
                TextColumn::make('number')->label('Numéro')->searchable()->placeholder('—'),
                TextColumn::make('company.name')->label('Artisan')->searchable()->sortable(),
                TextColumn::make('issued_at')->label('Émise le')->date('d/m/Y')->sortable(),
                TextColumn::make('period_start')
                    ->label('Période')
                    ->formatStateUsing(fn (Invoice $record): string => $record->period_start?->format('d/m').' → '.$record->period_end?->format('d/m/Y')),
                TextColumn::make('amount_excl_vat')->label('HTVA')->money('EUR', divideBy: 100)
                    ->summarize(Sum::make()->label('Total HTVA')->money('EUR', divideBy: 100)),
                TextColumn::make('vat')->label('TVA')->money('EUR', divideBy: 100)
                    ->summarize(Sum::make()->label('Total TVA')->money('EUR', divideBy: 100)),
                TextColumn::make('amount_incl_vat')->label('TVAC')->money('EUR', divideBy: 100)
                    ->summarize(Sum::make()->label('Total TVAC')->money('EUR', divideBy: 100)),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (Invoice $record): string => $record->statusLabel())
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'open' => 'warning',
                        'uncollectible' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('peppol_status')->label('Peppol')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(Invoice::STATUS_LABELS),
                SelectFilter::make('company')->label('Artisan')->relationship('company', 'name')->searchable(),
                Filter::make('period')
                    ->form([
                        DatePicker::make('from')->label('Émises depuis le'),
                        DatePicker::make('until')->label('Jusqu\'au'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('issued_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('issued_at', '<=', $date))),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('PDF')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (Invoice $record): bool => filled($record->pdf_url))
                    ->url(fn (Invoice $record): ?string => $record->pdf_url)
                    ->openUrlInNewTab(),
            ]);
    }
}
