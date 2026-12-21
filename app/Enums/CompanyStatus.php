<?php

namespace App\Enums;

enum CompanyStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';

    /**
     * Whether an artisan with this status still receives the full service.
     */
    public function isOperational(): bool
    {
        return in_array($this, [self::Trialing, self::Active, self::PastDue], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Trialing => 'Essai gratuit',
            self::Active => 'Actif',
            self::PastDue => 'Paiement en retard',
            self::Suspended => 'Suspendu',
            self::Cancelled => 'Résilié',
        };
    }
}
