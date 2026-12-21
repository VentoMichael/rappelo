<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use App\Models\AuditLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('Date'))->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('user.name')->label(__('Par'))->placeholder(__('Système')),
                TextColumn::make('company.name')->label(__('Artisan'))->placeholder('—')->searchable(),
                TextColumn::make('action')->label(__('Action'))->badge()->color('gray')->searchable(),
                TextColumn::make('details')
                    ->label(__('Détails'))
                    ->formatStateUsing(fn (AuditLog $record): string => $record->details === null || $record->details === []
                        ? ''
                        : (string) json_encode($record->details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
                    ->limit(80)
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('company')->label(__('Artisan'))->relationship('company', 'name')->searchable(),
                SelectFilter::make('action')->label(__('Action'))->options(fn (): array => AuditLog::query()->distinct()->orderBy('action')->pluck('action', 'action')->all()),
            ]);
    }
}
