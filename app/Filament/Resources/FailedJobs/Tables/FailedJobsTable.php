<?php

namespace App\Filament\Resources\FailedJobs\Tables;

use App\Models\FailedJob;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Artisan;

class FailedJobsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('failed_at', 'desc')
            ->emptyStateHeading(__('Aucune tâche en échec'))
            ->emptyStateDescription(__('Les envois de SMS et d\'e-mails passent tous.'))
            ->columns([
                TextColumn::make('failed_at')->label(__('Échec le'))->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('payload')->label(__('Tâche'))->formatStateUsing(fn (FailedJob $record): string => $record->displayName()),
                TextColumn::make('queue')->label(__('File')),
                TextColumn::make('exception')
                    ->label(__('Erreur'))
                    ->formatStateUsing(fn (FailedJob $record): string => $record->shortException())
                    ->wrap(),
            ])
            ->recordActions([
                Action::make('retry')
                    ->label(__('Relancer'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->action(function (FailedJob $record): void {
                        Artisan::call('queue:retry', ['id' => [$record->uuid]]);
                        Notification::make()->title(__('Tâche relancée'))->success()->send();
                    }),
                Action::make('forget')
                    ->label(__('Supprimer'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (FailedJob $record): void {
                        Artisan::call('queue:forget', ['id' => $record->uuid]);
                        Notification::make()->title(__('Tâche supprimée'))->success()->send();
                    }),
            ]);
    }
}
