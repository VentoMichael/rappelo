<?php

namespace App\Filament\Resources\RappeloNumbers\Tables;

use App\Actions\Companies\AssignRappeloNumber;
use App\Models\AuditLog;
use App\Models\RappeloNumber;
use App\Support\PhoneNumber;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RappeloNumbersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('company'))
            ->defaultSort('id', 'desc')
            ->emptyStateHeading(__('Aucun numéro'))
            ->emptyStateDescription(__('Achetez des numéros belges chez Twilio, puis ajoutez-les ici : chaque nouvel artisan en reçoit un automatiquement.'))
            ->columns([
                TextColumn::make('number')
                    ->label(__('Numéro'))
                    ->formatStateUsing(fn (RappeloNumber $record): string => PhoneNumber::format($record->number))
                    ->description(fn (RappeloNumber $record): string => $record->number)
                    ->searchable(),
                TextColumn::make('company.name')
                    ->label(__('Artisan'))
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('state')
                    ->label(__('État'))
                    ->badge()
                    ->state(fn (RappeloNumber $record): string => match (true) {
                        $record->company !== null => __('Attribué'),
                        $record->isResting() => __('En repos jusqu\'au :date', ['date' => $record->availableAgainAt()?->format('d/m/Y')]),
                        default => __('Libre'),
                    })
                    ->color(fn (RappeloNumber $record): string => match (true) {
                        $record->company !== null => 'info',
                        $record->isResting() => 'gray',
                        default => 'success',
                    }),
                IconColumn::make('can_send_sms')->label(__('Envoie des SMS'))->boolean(),
            ])
            ->recordActions([
                Action::make('takeBack')
                    ->label(__('Reprendre'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('danger')
                    ->visible(fn (RappeloNumber $record): bool => $record->company !== null)
                    ->requiresConfirmation()
                    ->modalDescription(__('Les appels manqués de cet artisan n\'arriveront plus dans Rappelo. Demandez-lui de composer ##61# pour arrêter le renvoi. Le numéro se repose ensuite :days jours avant de servir à un autre artisan.', ['days' => config('rappelo.numbers.rest_days')]))
                    ->action(function (RappeloNumber $record): void {
                        $company = $record->company;
                        $company?->update(['twilio_number' => null]);
                        AuditLog::record('company.number_taken_back', $company, ['number' => $record->number]);
                        Notification::make()->title(__('Numéro repris'))->success()->send();
                    }),
                Action::make('makeAvailable')
                    ->label(__('Rendre libre maintenant'))
                    ->icon(Heroicon::OutlinedBolt)
                    ->visible(fn (RappeloNumber $record): bool => $record->company === null && $record->isResting())
                    ->requiresConfirmation()
                    ->modalDescription(__('L\'ancien artisan renvoie peut-être encore ses appels vers ce numéro : ils arriveraient chez le nouveau.'))
                    ->action(function (RappeloNumber $record, AssignRappeloNumber $assignRappeloNumber): void {
                        $record->update(['released_at' => null]);
                        $assignRappeloNumber->toWaitingCompanies();
                        Notification::make()->title(__('Numéro libre'))->success()->send();
                    }),
                Action::make('remove')
                    ->label(__('Retirer'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (RappeloNumber $record): bool => $record->company === null)
                    ->requiresConfirmation()
                    ->modalDescription(__('Le numéro sort de la liste. Il reste payant tant que vous ne le supprimez pas chez Twilio.'))
                    ->action(function (RappeloNumber $record): void {
                        $record->delete();
                        AuditLog::record('number.removed', null, ['number' => $record->number]);
                        Notification::make()->title(__('Numéro retiré'))->success()->send();
                    }),
            ]);
    }
}
