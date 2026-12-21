<?php

namespace App\Enums;

enum LeadSource: string
{
    case Call = 'appel';
    case Site = 'site';
    case Facebook = 'facebook';
    case Google = 'google';
    case Instagram = 'instagram';
    case WhatsApp = 'whatsapp';
    case Qr = 'qr';
    case Direct = 'direct';

    public function label(): string
    {
        return match ($this) {
            self::Call => __('Appel manqué'),
            self::Site => __('Site web'),
            self::Facebook => 'Facebook',
            self::Google => __('Fiche Google'),
            self::Instagram => 'Instagram',
            self::WhatsApp => 'WhatsApp',
            self::Qr => __('QR code'),
            self::Direct => __('Lien direct'),
        };
    }
}
