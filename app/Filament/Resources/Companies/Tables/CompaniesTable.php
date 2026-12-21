<?php

namespace App\Filament\Resources\Companies\Tables;

use App\Enums\CompanyStatus;
use App\Filament\Resources\Companies\CompanyActions;
use App\Models\Company;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Artisan')
                    ->description(fn (Company $record): string => $record->formattedPhone())
                    ->searchable(['name', 'slug', 'email', 'phone'])
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->sortable(),
                TextColumn::make('trial_ends_at')
                    ->label('Fin d\'essai')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('last_paid_at')
                    ->label('Dernier paiement')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('sms_used_this_month')
                    ->label('SMS du mois')
                    ->formatStateUsing(fn (Company $record): string => "{$record->sms_used_this_month} / {$record->sms_quota}")
                    ->sortable(),
                TextColumn::make('calls_this_month')
                    ->label('Appels du mois')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('leads_this_month')
                    ->label('Demandes du mois')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Inscrit le')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options(CompanyStatus::class),
            ])
            ->recordActions([
                EditAction::make()->label('Fiche'),
                ActionGroup::make(CompanyActions::all()),
            ]);
    }
}
