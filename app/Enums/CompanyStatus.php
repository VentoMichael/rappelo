<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CompanyStatus: string implements HasColor, HasLabel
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
            self::Trialing => __('Essai gratuit'),
            self::Active => __('Actif'),
            self::PastDue => __('Paiement en retard'),
            self::Suspended => __('Suspendu'),
            self::Cancelled => __('Résilié'),
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Trialing => 'info',
            self::Active => 'success',
            self::PastDue => 'warning',
            self::Suspended, self::Cancelled => 'danger',
        };
    }
}
