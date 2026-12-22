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
    case Referral = 'recommandation';
    case Phone = 'telephone';
    case Test = 'test';

    /**
     * The source named in a public link. "Phone" and "Test" are reserved for
     * what artisans add themselves, from their agenda or the test page.
     */
    public static function fromLink(mixed $value): self
    {
        $source = is_string($value) ? self::tryFrom($value) : null;

        return $source === null || in_array($source, [self::Phone, self::Test], true) ? self::Direct : $source;
    }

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
            self::Referral => __('Recommandé par Rappelo'),
            self::Phone => __('Par téléphone'),
            self::Test => __('Essai'),
        };
    }
}
