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
            self::Mobile => __('GSM'),
            self::Landline => __('Fixe'),
            self::Hidden => __('Numéro masqué'),
            self::Foreign => __('Numéro étranger'),
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
