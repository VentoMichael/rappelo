<?php

namespace App\Filament\Resources\Calls;

use App\Filament\Concerns\HasSentenceCaseLabels;
use App\Filament\Resources\Calls\Pages\ListCalls;
use App\Filament\Resources\Calls\Tables\CallsTable;
use App\Models\Call;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class CallResource extends Resource
{
    use HasSentenceCaseLabels;

    protected static ?string $model = Call::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|UnitEnum|null $navigationGroup = 'monitoring';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('appel manqué');
    }

    public static function getPluralModelLabel(): string
    {
        return __('appels manqués');
    }

    public static function table(Table $table): Table
    {
        return CallsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCalls::route('/'),
        ];
    }
}
