<?php

namespace App\Filament\Resources\Companies;

use App\Actions\Companies\AssignRappeloNumber;
use App\Actions\Testing\SimulateMissedCall;
use App\Enums\CompanyStatus;
use App\Jobs\SyncCompanyBilling;
use App\Models\AuditLog;
use App\Models\Company;
use App\Notifications\LoginLink;
use App\Rules\BelgianMobile;
use App\Support\PhoneNumber;
use App\Support\PhoneVerification;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Admin actions on an artisan, shared by the list and the edit page.
 */
class CompanyActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [
            self::impersonate(),
            self::sendLoginLink(),
            self::confirmPhone(),
            self::assignNumber(),
            self::simulateMissedCall(),
            self::extendTrial(),
            self::changeQuota(),
            self::syncBilling(),
            self::suspend(),
            self::reactivate(),
        ];
    }

    public static function suspend(): Action
    {
        return Action::make('suspend')
            ->label(__('Suspendre'))
            ->icon(Heroicon::OutlinedPauseCircle)
            ->color('danger')
            ->visible(fn (Company $record): bool => $record->isOperational())
            ->requiresConfirmation()
            ->modalDescription(__('Plus aucun SMS ni e-mail. Le message vocal et le formulaire donneront seulement le numéro de l\'artisan.'))
            ->action(function (Company $record): void {
                $record->update(['status' => CompanyStatus::Suspended, 'suspended_at' => now(), 'grace_ends_at' => null]);
                AuditLog::record('company.suspended', $record);
                Notification::make()->title(__('Artisan suspendu'))->success()->send();
            });
    }

    public static function reactivate(): Action
    {
        return Action::make('reactivate')
            ->label(__('Réactiver'))
            ->icon(Heroicon::OutlinedPlayCircle)
            ->color('success')
            ->visible(fn (Company $record): bool => ! $record->isOperational())
            ->requiresConfirmation()
            ->action(function (Company $record): void {
                $record->update([
                    'status' => CompanyStatus::Active,
                    'suspended_at' => null,
                    'grace_ends_at' => null,
                    'cancelled_at' => null,
                    'data_purged_at' => null,
                ]);
                AuditLog::record('company.reactivated', $record);
                Notification::make()->title(__('Artisan réactivé'))->success()->send();
            });
    }

    public static function extendTrial(): Action
    {
        return Action::make('extendTrial')
            ->label(__('Prolonger l\'essai'))
            ->icon(Heroicon::OutlinedCalendarDays)
            ->visible(fn (Company $record): bool => $record->status !== CompanyStatus::Active)
            ->schema([
                TextInput::make('days')->label(__('Nombre de jours'))->numeric()->integer()->minValue(1)->maxValue(365)->default(30)->required(),
            ])
            ->action(function (Company $record, array $data): void {
                $from = $record->trial_ends_at?->isFuture() ? $record->trial_ends_at : now();
                $record->update([
                    'status' => CompanyStatus::Trialing,
                    'trial_ends_at' => $from->addDays((int) $data['days']),
                    'grace_ends_at' => null,
                    'suspended_at' => null,
                    'cancelled_at' => null,
                    'data_purged_at' => null,
                ]);
                AuditLog::record('company.trial_extended', $record, ['days' => (int) $data['days']]);
                Notification::make()->title(__('Essai prolongé jusqu\'au :date', ['date' => $record->trial_ends_at?->translatedFormat('j F Y')]))->success()->send();
            });
    }

    public static function changeQuota(): Action
    {
        return Action::make('changeQuota')
            ->label(__('Quota SMS'))
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->fillForm(fn (Company $record): array => ['sms_quota' => $record->sms_quota, 'sms_daily_cap' => $record->sms_daily_cap])
            ->schema([
                TextInput::make('sms_quota')->label(__('SMS par mois'))->numeric()->integer()->minValue(0)->required(),
                TextInput::make('sms_daily_cap')->label(__('Plafond par jour'))->numeric()->integer()->minValue(0)->required(),
            ])
            ->action(function (Company $record, array $data): void {
                $before = $record->only(['sms_quota', 'sms_daily_cap']);
                $record->update(['sms_quota' => (int) $data['sms_quota'], 'sms_daily_cap' => (int) $data['sms_daily_cap']]);
                AuditLog::record('company.quota_changed', $record, ['before' => $before, 'after' => $record->only(['sms_quota', 'sms_daily_cap'])]);
                Notification::make()->title(__('Quota mis à jour'))->success()->send();
            });
    }

    public static function impersonate(): Action
    {
        return Action::make('impersonate')
            ->label(__('Se connecter en tant que l\'artisan'))
            ->icon(Heroicon::OutlinedArrowRightEndOnRectangle)
            ->visible(fn (Company $record): bool => $record->users()->exists())
            ->requiresConfirmation()
            ->modalDescription(__('L\'action est journalisée. Revenez à l\'admin avec le bandeau en haut de l\'espace artisan.'))
            ->action(function (Company $record): RedirectResponse {
                $admin = Auth::user();
                $user = $record->users()->oldest('id')->firstOrFail();

                AuditLog::record('company.impersonated', $record, ['user_id' => $user->id]);

                session()->put('impersonator_id', $admin?->id);
                Auth::login($user);

                return redirect()->route('app.leads');
            });
    }

    public static function sendLoginLink(): Action
    {
        return Action::make('sendLoginLink')
            ->label(__('Envoyer un lien de connexion'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->visible(fn (Company $record): bool => $record->users()->exists())
            ->action(function (Company $record): void {
                $user = $record->users()->oldest('id')->firstOrFail();
                $user->notify(new LoginLink);
                Notification::make()->title(__('Lien envoyé à :email', ['email' => $user->email]))->success()->send();
            });
    }

    /**
     * For an artisan who cannot receive the code, such as one with a landline.
     */
    public static function confirmPhone(): Action
    {
        return Action::make('confirmPhone')
            ->label(__('Confirmer son téléphone'))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->visible(fn (Company $record): bool => ! $record->hasVerifiedPhone())
            ->requiresConfirmation()
            ->modalDescription(fn (Company $record): string => __('Seulement si vous avez parlé à l\'artisan au :phone. Ses SMS pourront partir et il recevra un numéro Rappelo.', ['phone' => $record->formattedPhone()]))
            ->action(function (Company $record, PhoneVerification $phoneVerification): void {
                $phoneVerification->markVerified($record);
                AuditLog::record('company.phone_confirmed', $record, ['phone' => $record->phone]);
                Notification::make()->title(__('Téléphone confirmé'))->success()->send();
            });
    }

    public static function assignNumber(): Action
    {
        return Action::make('assignNumber')
            ->label(__('Attribuer un numéro Rappelo'))
            ->icon(Heroicon::OutlinedPhoneArrowDownLeft)
            ->visible(fn (Company $record): bool => $record->canReceiveNumber())
            ->action(function (Company $record, AssignRappeloNumber $assignRappeloNumber): void {
                $assignRappeloNumber->handle($record)
                    ? Notification::make()->title(__('Numéro attribué : :number', ['number' => PhoneNumber::format($record->twilio_number)]))->success()->send()
                    : Notification::make()->title(__('Aucun numéro libre'))->body(__('Ajoutez des numéros dans « Numéros Rappelo ».'))->danger()->send();
            });
    }

    public static function simulateMissedCall(): Action
    {
        return Action::make('simulateMissedCall')
            ->label(__('Simuler un appel manqué'))
            ->icon(Heroicon::OutlinedPhoneXMark)
            ->modalDescription(__('Comme si ce numéro avait appelé l\'artisan sans réponse : il reçoit le SMS avec le lien du formulaire. Idéal pour une démo ou pour tester l\'installation.'))
            ->schema([
                TextInput::make('phone')->label(__('Numéro de l\'appelant (GSM)'))->tel()->required()
                    ->rule(new BelgianMobile),
            ])
            ->action(function (Company $record, array $data, SimulateMissedCall $simulateMissedCall): void {
                $simulateMissedCall->handle($record, PhoneNumber::normalize($data['phone']));
                Notification::make()->title(__('Appel simulé : le SMS part dans quelques secondes'))->success()->send();
            });
    }

    public static function syncBilling(): Action
    {
        return Action::make('syncBilling')
            ->label(__('Synchroniser la facturation'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (Company $record): bool => filled($record->stripe_id))
            ->action(function (Company $record): void {
                SyncCompanyBilling::dispatch($record);
                Notification::make()->title(__('Synchronisation lancée'))->success()->send();
            });
    }
}
