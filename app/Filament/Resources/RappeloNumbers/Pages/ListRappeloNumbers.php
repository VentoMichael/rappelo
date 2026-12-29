<?php

namespace App\Filament\Resources\RappeloNumbers\Pages;

use App\Actions\Companies\AssignRappeloNumber;
use App\Filament\Resources\RappeloNumbers\RappeloNumberResource;
use App\Models\AuditLog;
use App\Models\RappeloNumber;
use App\Services\Twilio\TwilioNumbers;
use App\Support\PhoneNumber;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

class ListRappeloNumbers extends ListRecords
{
    protected static string $resource = RappeloNumberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->importAction(),
            Action::make('addNumbers')
                ->label(__('Ajouter à la main'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('gray')
                ->modalDescription(__('Chez votre opérateur, l\'adresse à appeler (webhook voix, POST) est la même pour tous les numéros : :url', ['url' => route('webhooks.voice.shared')]))
                ->schema([
                    Textarea::make('numbers')
                        ->label(__('Numéros, un par ligne'))
                        ->placeholder("+32460000000\n+32460000001")
                        ->rows(5)
                        ->required()
                        ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            foreach ($this->lines((string) $value) as $line) {
                                if (PhoneNumber::normalize($line) === null) {
                                    $fail(__('« :number » n\'est pas un numéro valide.', ['number' => $line]));
                                }
                            }
                        }),
                    Toggle::make('can_send_sms')
                        ->label(__('Ces numéros envoient aussi des SMS'))
                        ->helperText(__('Sinon, les SMS partent du numéro commun (RAPPELO_SMS_FROM).'))
                        ->default(true),
                ])
                ->action(function (array $data): void {
                    $this->addToStock(array_map(
                        fn (string $line): array => ['number' => (string) PhoneNumber::normalize($line), 'can_send_sms' => (bool) $data['can_send_sms']],
                        $this->lines($data['numbers']),
                    ));
                }),
        ];
    }

    private function importAction(): Action
    {
        return Action::make('importFromTwilio')
            ->label(__('Importer depuis Twilio'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->visible(fn (TwilioNumbers $twilioNumbers): bool => $twilioNumbers->isConfigured())
            ->modalDescription(__('Les appels des numéros choisis seront envoyés à Rappelo : leur réglage actuel chez Twilio est remplacé.'))
            ->schema([
                CheckboxList::make('sids')
                    ->label(__('Numéros de votre compte Twilio'))
                    ->helperText(__('Rien dans la liste ? Tous vos numéros sont déjà ajoutés, ou Twilio ne répond pas.'))
                    ->options(fn (): array => collect($this->numbersToImport())->mapWithKeys(fn (array $number): array => [$number['sid'] => PhoneNumber::format($number['number'])])->all())
                    ->required(),
            ])
            ->action(function (array $data, TwilioNumbers $twilioNumbers): void {
                $chosen = array_values(array_filter($this->numbersToImport(), fn (array $number): bool => in_array($number['sid'], $data['sids'], true)));

                try {
                    foreach ($chosen as $number) {
                        $twilioNumbers->connect($number['sid']);
                    }
                } catch (ConnectionException|RequestException $exception) {
                    report($exception);
                    Notification::make()->title(__('Twilio n\'a pas accepté le réglage : rien n\'est ajouté. Réessayez.'))->danger()->send();

                    return;
                }

                $this->addToStock($chosen);
            });
    }

    /**
     * @return list<array{sid: string, number: string, can_send_sms: bool}>
     */
    private function numbersToImport(): array
    {
        try {
            $numbers = app(TwilioNumbers::class)->all();
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            return [];
        }

        $known = RappeloNumber::query()->pluck('number')->all();

        return array_values(array_filter($numbers, fn (array $number): bool => ! in_array($number['number'], $known, true)));
    }

    /**
     * @param  list<array{number: string, can_send_sms: bool, ...}>  $numbers
     */
    private function addToStock(array $numbers): void
    {
        $added = 0;

        foreach ($numbers as $number) {
            $added += (int) RappeloNumber::query()->firstOrCreate(['number' => $number['number']], ['can_send_sms' => $number['can_send_sms']])->wasRecentlyCreated;
        }

        AuditLog::record('number.added', null, ['numbers' => array_column($numbers, 'number')]);
        $served = app(AssignRappeloNumber::class)->toWaitingCompanies();

        Notification::make()
            ->title(trans_choice(':count numéro ajouté|:count numéros ajoutés', $added, ['count' => $added]))
            ->body($served > 0 ? trans_choice(':count artisan en attente servi|:count artisans en attente servis', $served, ['count' => $served]) : null)
            ->success()
            ->send();
    }

    /**
     * @return list<string>
     */
    private function lines(string $text): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/[\r\n,;]+/', $text) ?: [])));
    }
}
