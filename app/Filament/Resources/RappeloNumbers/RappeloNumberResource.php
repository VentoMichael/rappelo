<?php

namespace App\Filament\Resources\RappeloNumbers;

use App\Filament\Concerns\HasSentenceCaseLabels;
use App\Filament\Resources\RappeloNumbers\Pages\ListRappeloNumbers;
use App\Filament\Resources\RappeloNumbers\Tables\RappeloNumbersTable;
use App\Models\Company;
use App\Models\RappeloNumber;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RappeloNumberResource extends Resource
{
    use HasSentenceCaseLabels;

    protected static ?string $model = RappeloNumber::class;

    protected static ?string $slug = 'numbers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoneArrowDownLeft;

    protected static string|UnitEnum|null $navigationGroup = 'artisans';

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('numéro Rappelo');
    }

    public static function getPluralModelLabel(): string
    {
        return __('numéros Rappelo');
    }

    /**
     * How many artisans wait for a number.
     */
    public static function getNavigationBadge(): ?string
    {
        $waiting = Company::query()->waitingForNumber()->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return __('Artisans en attente d\'un numéro');
    }

    public static function table(Table $table): Table
    {
        return RappeloNumbersTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRappeloNumbers::route('/'),
        ];
    }
}
