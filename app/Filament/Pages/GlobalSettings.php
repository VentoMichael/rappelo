<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class GlobalSettings extends Page
{
    protected string $view = 'filament.pages.global-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = 'Système';

    protected static ?string $navigationLabel = 'Réglages globaux';

    protected static ?string $title = 'Réglages globaux';

    protected static ?int $navigationSort = 1;

    public function smsEnabled(): bool
    {
        return (bool) Setting::get(Setting::SMS_ENABLED, true);
    }

    public function dailyCap(): ?int
    {
        $cap = Setting::get(Setting::SMS_DAILY_CAP);

        return $cap === null ? null : (int) $cap;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('disableSms')
                ->label('Couper tous les SMS')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('danger')
                ->visible(fn (): bool => $this->smsEnabled())
                ->requiresConfirmation()
                ->modalDescription('Plus aucun SMS ne part, pour aucun artisan, jusqu\'à ce que vous les réactiviez. Les e-mails continuent.')
                ->action(function (): void {
                    Setting::put(Setting::SMS_ENABLED, false);
                    AuditLog::record('settings.sms_disabled');
                    Notification::make()->title('Tous les SMS sont coupés')->warning()->send();
                }),
            Action::make('enableSms')
                ->label('Réactiver les SMS')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (): bool => ! $this->smsEnabled())
                ->requiresConfirmation()
                ->action(function (): void {
                    Setting::put(Setting::SMS_ENABLED, true);
                    AuditLog::record('settings.sms_enabled');
                    Notification::make()->title('Les SMS sont réactivés')->success()->send();
                }),
            Action::make('dailyCap')
                ->label('Plafond SMS global')
                ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                ->color('gray')
                ->fillForm(fn (): array => ['cap' => $this->dailyCap()])
                ->schema([
                    TextInput::make('cap')
                        ->label('SMS maximum par artisan et par jour')
                        ->helperText('S\'ajoute au plafond de chaque artisan : le plus bas des deux s\'applique. Laissez vide pour ne pas limiter.')
                        ->numeric()
                        ->integer()
                        ->minValue(0),
                ])
                ->action(function (array $data): void {
                    $cap = filled($data['cap']) ? (int) $data['cap'] : null;
                    Setting::put(Setting::SMS_DAILY_CAP, $cap);
                    AuditLog::record('settings.sms_daily_cap', null, ['cap' => $cap]);
                    Notification::make()->title('Plafond enregistré')->success()->send();
                }),
        ];
    }
}
