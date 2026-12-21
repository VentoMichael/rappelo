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
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('user.name')->label('Par')->placeholder('Système'),
                TextColumn::make('company.name')->label('Artisan')->placeholder('—')->searchable(),
                TextColumn::make('action')->label('Action')->badge()->color('gray')->searchable(),
                TextColumn::make('details')
                    ->label('Détails')
                    ->formatStateUsing(fn (AuditLog $record): string => $record->details === null || $record->details === []
                        ? ''
                        : (string) json_encode($record->details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
                    ->limit(80)
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('company')->label('Artisan')->relationship('company', 'name')->searchable(),
                SelectFilter::make('action')->label('Action')->options(fn (): array => AuditLog::query()->distinct()->orderBy('action')->pluck('action', 'action')->all()),
            ]);
    }
}
