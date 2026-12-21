<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MessageStatus: string implements HasLabel
{
    case Sent = 'sent';
    case Failed = 'failed';
    case Blocked = 'blocked';

    public function getLabel(): string
    {
        return match ($this) {
            self::Sent => __('Envoyé'),
            self::Failed => __('Échec'),
            self::Blocked => __('Bloqué'),
        };
    }
}
