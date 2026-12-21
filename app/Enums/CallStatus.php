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
            self::Received => __('Reçu'),
            self::Texted => __('SMS envoyé'),
            self::NotTexted => __('À rappeler'),
            self::AlreadyTexted => __('Déjà contacté (24 h)'),
            self::Blocked => __('SMS bloqué'),
            self::Converted => __('Demande reçue'),
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
