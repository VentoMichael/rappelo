<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Models\AvailabilityRule;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Opening hours: used to promise the client a response time and to
 * suggest appointment slots.
 */
class AvailabilityRulesRelationManager extends RelationManager
{
    protected static string $relationship = 'availabilityRules';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Horaires');
    }

    /**
     * @return array<int, string>
     */
    public static function weekdays(): array
    {
        return array_map(fn (string $day): string => __($day), AvailabilityRule::WEEKDAYS);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Select::make('weekday')->label(__('Jour'))->options(self::weekdays())->required(),
                TimePicker::make('start_time')->label(__('De'))->seconds(false)->required(),
                TimePicker::make('end_time')->label(__('À'))->seconds(false)->required()->after('start_time'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('weekday')
            ->columns([
                TextColumn::make('weekday')->label(__('Jour'))->formatStateUsing(fn (int $state): string => self::weekdays()[$state] ?? (string) $state),
                TextColumn::make('start_time')->label(__('De'))->formatStateUsing(fn (string $state): string => substr($state, 0, 5)),
                TextColumn::make('end_time')->label(__('À'))->formatStateUsing(fn (string $state): string => substr($state, 0, 5)),
            ])
            ->headerActions([
                CreateAction::make()->label(__('Ajouter une plage')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
