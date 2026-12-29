<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Actions\Companies\CreateCompany;
use App\Filament\Resources\Companies\CompanyResource;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\Billing\WelcomeArtisan;
use App\Rules\ValidPhoneNumber;
use App\Support\PhoneVerification;
use App\Support\TradeTemplates;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCompanies extends ListRecords
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('installArtisan')
                ->label(__('Installer un artisan'))
                ->icon(Heroicon::OutlinedPlus)
                ->modalDescription(__('Crée l\'entreprise en essai gratuit, avec les types d\'intervention de son métier.'))
                ->schema([
                    TextInput::make('company_name')->label(__('Nom de l\'entreprise'))->required()->maxLength(120),
                    Select::make('trade')->label(__('Métier'))->options(TradeTemplates::options())->default('plombier')->required(),
                    TextInput::make('name')->label(__('Nom de l\'artisan'))->required()->maxLength(255),
                    TextInput::make('email')->label(__('E-mail'))->email()->required()->unique(User::class, 'email'),
                    TextInput::make('phone')->label(__('GSM'))->tel()->required()
                        ->rule(new ValidPhoneNumber),
                    Toggle::make('phone_confirmed')
                        ->label(__('J\'ai parlé à l\'artisan à ce numéro'))
                        ->helperText(__('Ses SMS partent et il reçoit un numéro Rappelo tout de suite. Sinon, il confirme son GSM avec un code.'))
                        ->default(true),
                    Toggle::make('send_welcome')->label(__('Envoyer l\'e-mail de bienvenue avec un lien de connexion'))->default(true),
                ])
                ->action(function (array $data, CreateCompany $createCompany, PhoneVerification $phoneVerification): void {
                    $user = $createCompany->handle([
                        'company_name' => $data['company_name'],
                        'trade' => $data['trade'],
                        'phone' => $data['phone'],
                        'name' => $data['name'],
                        'email' => $data['email'],
                    ]);
                    $user->forceFill(['email_verified_at' => now()])->save();
                    $company = $user->company;

                    if ($data['send_welcome'] && $company !== null) {
                        $user->notify(new WelcomeArtisan($company));
                    }

                    if ($data['phone_confirmed'] && $company !== null) {
                        $phoneVerification->markVerified($company);
                    }

                    AuditLog::record('company.installed', $company);
                    Notification::make()->title(__('Artisan installé'))->success()->send();

                    if ($company !== null) {
                        $this->redirect(CompanyResource::getUrl('edit', ['record' => $company]));
                    }
                }),
        ];
    }
}
