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
            ->emptyStateHeading('Aucune tâche en échec')
            ->emptyStateDescription('Les envois de SMS et d\'e-mails passent tous.')
            ->columns([
                TextColumn::make('failed_at')->label('Échec le')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('payload')->label('Tâche')->formatStateUsing(fn (FailedJob $record): string => $record->displayName()),
                TextColumn::make('queue')->label('File'),
                TextColumn::make('exception')
                    ->label('Erreur')
                    ->formatStateUsing(fn (FailedJob $record): string => $record->shortException())
                    ->wrap(),
            ])
            ->recordActions([
                Action::make('retry')
                    ->label('Relancer')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->action(function (FailedJob $record): void {
                        Artisan::call('queue:retry', ['id' => [$record->uuid]]);
                        Notification::make()->title('Tâche relancée')->success()->send();
                    }),
                Action::make('forget')
                    ->label('Supprimer')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (FailedJob $record): void {
                        Artisan::call('queue:forget', ['id' => $record->uuid]);
                        Notification::make()->title('Tâche supprimée')->success()->send();
                    }),
            ]);
    }
}
