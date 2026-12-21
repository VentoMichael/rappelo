<?php

namespace App\Filament\Resources\MessageLogs\Tables;

use App\Enums\MessageStatus;
use App\Models\MessageLog;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MessageLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Envoyé le')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('company.name')->label('Artisan')->searchable()->sortable(),
                TextColumn::make('channel')->label('Canal')->badge()->color(fn (string $state): string => $state === 'sms' ? 'info' : 'gray'),
                TextColumn::make('recipient')->label('Destinataire')->searchable(),
                TextColumn::make('template')->label('Modèle')->toggleable(),
                TextColumn::make('body')->label('Contenu')->limit(60)->tooltip(fn (MessageLog $record): string => $record->body)->wrap(),
                TextColumn::make('status')->label('Statut')->badge()->color(fn (MessageStatus $state): string => match ($state) {
                    MessageStatus::Sent => 'success',
                    MessageStatus::Failed => 'danger',
                    MessageStatus::Blocked => 'warning',
                }),
                TextColumn::make('cost')->label('Coût')->money('EUR')->placeholder('—')
                    ->summarize(Sum::make()->label('Total')->money('EUR')),
            ])
            ->filters([
                SelectFilter::make('company')->label('Artisan')->relationship('company', 'name')->searchable(),
                SelectFilter::make('channel')->label('Canal')->options(['sms' => 'SMS', 'mail' => 'E-mail']),
                SelectFilter::make('status')->label('Statut')->options(MessageStatus::class),
                Filter::make('period')
                    ->form([
                        DatePicker::make('from')->label('Depuis le')->default(now()->startOfMonth()),
                        DatePicker::make('until')->label('Jusqu\'au'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date))),
            ]);
    }
}
