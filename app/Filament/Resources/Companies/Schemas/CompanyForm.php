<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Enums\CompanyStatus;
use App\Rules\BelgianVatNumber;
use App\Support\Locales;
use App\Support\TradeTemplates;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Entreprise'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label(__('Nom'))->required()->maxLength(120),
                        TextInput::make('slug')
                            ->label(__('Adresse du formulaire (/d/…)'))
                            ->required()
                            ->alphaDash()
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')->label(__('GSM'))->tel()->required(),
                        TextInput::make('email')->label(__('E-mail'))->email()->required(),
                        Select::make('trade')
                            ->label(__('Métier'))
                            ->helperText(__('Quand un artisan refuse une demande, le client voit d\'autres artisans du même métier.'))
                            ->options(TradeTemplates::options()),
                        Select::make('locale')
                            ->label(__('Langue'))
                            ->helperText(__('Langue des messages de l\'artisan et, par défaut, de ses clients.'))
                            ->options(Locales::SUPPORTED)
                            ->required(),
                        Toggle::make('accepts_urgent')->label(__('Accepte les urgences')),
                    ]),
                Section::make(__('Facturation'))
                    ->description(__('Nécessaire pour envoyer les factures via Peppol.'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('vat_number')
                            ->label(__('N° de TVA'))
                            ->placeholder('BE0123456789')
                            ->rule(new BelgianVatNumber),
                        TextInput::make('billing_address')->label(__('Adresse')),
                        TextInput::make('billing_postcode')->label(__('Code postal')),
                        TextInput::make('billing_city')->label(__('Localité')),
                    ]),
                Section::make(__('Téléphonie'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('twilio_number')
                            ->label(__('Numéro Rappelo (Twilio, format +32…)'))
                            ->regex('/^\+\d{8,15}$/')
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->whereNotNull('twilio_number'))
                            ->helperText(__('Attribué automatiquement depuis « Numéros Rappelo ». Webhook voix, le même pour tous : :url', ['url' => route('webhooks.voice.shared')])),
                        TextInput::make('sms_quota')->label(__('SMS par mois'))->numeric()->integer()->minValue(0)->required(),
                        TextInput::make('sms_daily_cap')->label(__('Plafond SMS par jour'))->numeric()->integer()->minValue(0)->required(),
                        TextInput::make('sms_used_this_month')->label(__('SMS utilisés ce mois'))->disabled()->dehydrated(false),
                        Textarea::make('voice_message')->label(__('Message vocal'))->rows(3)->columnSpanFull(),
                    ]),
                Section::make(__('Abonnement'))
                    ->columns(2)
                    ->schema([
                        Select::make('status')->label(__('Statut'))->options(CompanyStatus::class)->required(),
                        DateTimePicker::make('trial_ends_at')->label(__('Fin d\'essai')),
                        DateTimePicker::make('grace_ends_at')->label(__('Fin du délai de grâce')),
                        DateTimePicker::make('suspended_at')->label(__('Suspendu le')),
                        DateTimePicker::make('cancelled_at')->label(__('Résilié le')),
                        TextInput::make('stripe_id')->label(__('Client Stripe'))->disabled()->dehydrated(false),
                    ]),
            ]);
    }
}
