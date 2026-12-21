<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Enums\CompanyStatus;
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
                Section::make('Entreprise')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label('Nom')->required()->maxLength(120),
                        TextInput::make('slug')
                            ->label('Adresse du formulaire (/d/…)')
                            ->required()
                            ->alphaDash()
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')->label('GSM')->tel()->required(),
                        TextInput::make('email')->label('E-mail')->email()->required(),
                        Toggle::make('accepts_urgent')->label('Accepte les urgences'),
                    ]),
                Section::make('Téléphonie')
                    ->columns(2)
                    ->schema([
                        TextInput::make('twilio_number')
                            ->label('Numéro Rappelo (Twilio, format +32…)')
                            ->regex('/^\+\d{8,15}$/')
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule->whereNotNull('twilio_number'))
                            ->helperText('Webhook voix Twilio : '.url('/webhooks/voice').'/{id}'),
                        TextInput::make('sms_quota')->label('SMS par mois')->numeric()->integer()->minValue(0)->required(),
                        TextInput::make('sms_daily_cap')->label('Plafond SMS par jour')->numeric()->integer()->minValue(0)->required(),
                        TextInput::make('sms_used_this_month')->label('SMS utilisés ce mois')->disabled()->dehydrated(false),
                        Textarea::make('voice_message')->label('Message vocal')->rows(3)->columnSpanFull(),
                    ]),
                Section::make('Abonnement')
                    ->columns(2)
                    ->schema([
                        Select::make('status')->label('Statut')->options(CompanyStatus::class)->required(),
                        DateTimePicker::make('trial_ends_at')->label('Fin d\'essai'),
                        DateTimePicker::make('grace_ends_at')->label('Fin du délai de grâce'),
                        DateTimePicker::make('suspended_at')->label('Suspendu le'),
                        DateTimePicker::make('cancelled_at')->label('Résilié le'),
                        TextInput::make('stripe_id')->label('Client Stripe')->disabled()->dehydrated(false),
                    ]),
            ]);
    }
}
