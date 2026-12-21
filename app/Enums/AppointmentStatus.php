<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => __('Confirmé'),
            self::Cancelled => __('Annulé'),
            self::Done => __('Terminé'),
        };
    }
}
