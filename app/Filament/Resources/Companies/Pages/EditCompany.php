<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyActions;
use App\Filament\Resources\Companies\CompanyResource;
use App\Models\AuditLog;
use App\Models\Company;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\EditRecord;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        /** @var Company $company */
        $company = $this->getRecord();

        return [
            Action::make('form')
                ->label(__('Voir le formulaire'))
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->url($company->publicUrl())
                ->openUrlInNewTab(),
            ActionGroup::make(CompanyActions::all())->label(__('Actions'))->button(),
        ];
    }

    protected function afterSave(): void
    {
        $company = $this->getRecord();

        if ($company instanceof Company) {
            AuditLog::record('company.updated', $company, ['changes' => array_keys($company->getChanges())]);
        }
    }
}
