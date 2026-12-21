<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CallStatus: string implements HasLabel
{
    case Received = 'received';
    case Texted = 'texted';
    case NotTexted = 'not_texted';
    case AlreadyTexted = 'already_texted';
    case Blocked = 'blocked';
    case Converted = 'converted';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Reçu',
            self::Texted => 'SMS envoyé',
            self::NotTexted => 'À rappeler',
            self::AlreadyTexted => 'Déjà contacté (24 h)',
            self::Blocked => 'SMS bloqué',
            self::Converted => 'Demande reçue',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
