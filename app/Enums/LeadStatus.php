<?php

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case CallingBack = 'calling_back';
    case SlotsProposed = 'slots_proposed';
    case Confirmed = 'confirmed';
    case Done = 'done';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::New => __('Nouvelle'),
            self::CallingBack => __('Je rappelle'),
            self::SlotsProposed => __('En attente du client'),
            self::Confirmed => __('Confirmée'),
            self::Done => __('Terminée'),
            self::Declined => __('Refusée'),
            self::Cancelled => __('Annulée'),
        };
    }

    /**
     * The Flux badge colour used for this status.
     */
    public function color(): string
    {
        return match ($this) {
            self::New => 'blue',
            self::CallingBack => 'amber',
            self::SlotsProposed => 'violet',
            self::Confirmed => 'green',
            self::Done => 'zinc',
            self::Declined, self::Cancelled => 'red',
        };
    }

    /**
     * Whether the artisan can still act on the lead.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::New, self::CallingBack, self::SlotsProposed, self::Confirmed], true);
    }
}
