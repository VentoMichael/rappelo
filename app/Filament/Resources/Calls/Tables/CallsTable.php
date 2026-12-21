<?php

namespace App\Filament\Resources\Calls\Tables;

use App\Enums\CallerType;
use App\Enums\CallStatus;
use App\Support\PhoneNumber;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CallsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('Reçu le'))->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('company.name')->label(__('Artisan'))->searchable()->sortable(),
                TextColumn::make('from_number')
                    ->label(__('Appelant'))
                    ->formatStateUsing(fn (?string $state): string => $state === null ? __('Numéro masqué') : PhoneNumber::format($state))
                    ->placeholder(__('Numéro masqué'))
                    ->searchable(),
                TextColumn::make('from_type')->label(__('Type'))->badge()->color('gray'),
                TextColumn::make('status')->label(__('Résultat'))->badge()->color(fn (CallStatus $state): string => match ($state) {
                    CallStatus::Converted => 'success',
                    CallStatus::Texted, CallStatus::AlreadyTexted => 'info',
                    CallStatus::Blocked => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('sms_sent_at')->label(__('SMS envoyé'))->dateTime('H:i')->placeholder('—'),
                TextColumn::make('lead_id')->label(__('Demande'))->formatStateUsing(fn (int $state): string => '#'.$state)->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('company')->label(__('Artisan'))->relationship('company', 'name')->searchable(),
                SelectFilter::make('status')->label(__('Résultat'))->options(CallStatus::class),
                SelectFilter::make('from_type')->label(__('Type d\'appelant'))->options(CallerType::class),
            ]);
    }
}
