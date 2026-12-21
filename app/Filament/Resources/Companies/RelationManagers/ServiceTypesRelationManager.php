<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Models\ServiceType;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * The kinds of work the artisan offers on their form: whether a client may
 * flag them as urgent, and the triage questions asked for each.
 */
class ServiceTypesRelationManager extends RelationManager
{
    protected static string $relationship = 'serviceTypes';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Types d\'intervention');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('label')->label(__('Nom'))->required()->maxLength(80),
                TextInput::make('duration_minutes')->label(__('Durée (minutes)'))->numeric()->integer()->minValue(15)->maxValue(480)->default(60)->required(),
                Toggle::make('is_urgent_allowed')
                    ->label(__('Le client peut la signaler comme urgente'))
                    ->helperText(__('Ex. fuite active, porte bloquée. Une demande urgente est signalée en rouge et l\'artisan est relancé.'))
                    ->default(true),
                Toggle::make('active')->label(__('Proposé sur le formulaire'))->default(true),
                TagsInput::make('triage_questions')
                    ->label(__('Questions de tri'))
                    ->helperText(__('Questions oui / non posées au client. Appuyez sur Entrée après chaque question.'))
                    ->placeholder(__('Ex. : L\'eau coule-t-elle encore ?'))
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->defaultSort('label')
            ->columns([
                TextColumn::make('label')->label(__('Nom'))->searchable(),
                TextColumn::make('duration_minutes')->label(__('Durée'))->suffix(' min'),
                IconColumn::make('is_urgent_allowed')->label(__('Urgence possible'))->boolean(),
                TextColumn::make('triage_questions')
                    ->label(__('Questions de tri'))
                    ->formatStateUsing(fn (ServiceType $record): string => implode(' · ', $record->triage_questions ?? []))
                    ->limit(60)
                    ->placeholder('—'),
                ToggleColumn::make('active')->label(__('Actif')),
            ])
            ->headerActions([
                CreateAction::make()->label(__('Ajouter un type')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
