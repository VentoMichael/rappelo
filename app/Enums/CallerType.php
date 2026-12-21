<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CallerType: string implements HasLabel
{
    case Mobile = 'gsm';
    case Landline = 'fixe';
    case Hidden = 'masque';
    case Foreign = 'etranger';

    public function label(): string
    {
        return match ($this) {
            self::Mobile => 'GSM',
            self::Landline => 'Fixe',
            self::Hidden => 'Numéro masqué',
            self::Foreign => 'Numéro étranger',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
