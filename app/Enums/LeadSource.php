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
            self::Call => 'Appel manqué',
            self::Site => 'Site web',
            self::Facebook => 'Facebook',
            self::Google => 'Fiche Google',
            self::Instagram => 'Instagram',
            self::WhatsApp => 'WhatsApp',
            self::Qr => 'QR code',
            self::Direct => 'Lien direct',
        };
    }
}
