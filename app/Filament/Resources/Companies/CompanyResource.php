<?php

namespace App\Filament\Resources\Companies;

use App\Filament\Concerns\HasSentenceCaseLabels;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\Companies\RelationManagers\AvailabilityRulesRelationManager;
use App\Filament\Resources\Companies\RelationManagers\ServiceTypesRelationManager;
use App\Filament\Resources\Companies\Schemas\CompanyForm;
use App\Filament\Resources\Companies\Tables\CompaniesTable;
use App\Models\Company;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CompanyResource extends Resource
{
    use HasSentenceCaseLabels;

    protected static ?string $model = Company::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'artisans';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('artisan');
    }

    public static function getPluralModelLabel(): string
    {
        return __('artisans');
    }

    public static function form(Schema $schema): Schema
    {
        return CompanyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompaniesTable::configure($table);
    }

    /**
     * @return Builder<Company>
     */
    public static function getEloquentQuery(): Builder
    {
        $startOfMonth = now()->startOfMonth();

        return Company::query()
            ->withCount([
                'calls as calls_this_month' => fn (Builder $query) => $query->withoutGlobalScopes()->where('created_at', '>=', $startOfMonth),
                'leads as leads_this_month' => fn (Builder $query) => $query->withoutGlobalScopes()->where('created_at', '>=', $startOfMonth),
            ])
            ->withMax('billingInvoices as last_paid_at', 'paid_at');
    }

    public static function getRelations(): array
    {
        return [
            ServiceTypesRelationManager::class,
            AvailabilityRulesRelationManager::class,
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCompanies::route('/'),
            'edit' => EditCompany::route('/{record}/edit'),
        ];
    }
}
