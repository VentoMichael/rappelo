<?php

namespace App\Enums;

/**
 * What happened when an artisan asked for a code to confirm their phone.
 */
enum PhoneCodeResult
{
    case Sent;
    case NotMobile;
    case TooMany;
    case Failed;

    public function message(): string
    {
        return match ($this) {
            self::Sent => __('Code envoyé par SMS. Il est valable 10 minutes.'),
            self::NotMobile => __('Indiquez un GSM belge (04…).'),
            self::TooMany => __('Trop de codes demandés. Réessayez dans une heure.'),
            self::Failed => __('Le SMS n\'a pas pu partir. Réessayez dans quelques minutes.'),
        };
    }
}
