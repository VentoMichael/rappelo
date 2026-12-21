<?php

namespace App\Services\Billing;

use Illuminate\Support\Number;

/**
 * One way to pay the subscription: a recurring price, monthly or yearly.
 */
class Plan
{
    public const MONTH = 'month';

    public const YEAR = 'year';

    /**
     * @param  string  $id  The provider's price id, sent back at checkout.
     * @param  int  $amount  Price excluding VAT, in cents, for one interval.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $interval,
        public readonly int $amount,
        public readonly string $currency = 'eur',
    ) {}

    public function isYearly(): bool
    {
        return $this->interval === self::YEAR;
    }

    public function monthlyAmount(): int
    {
        return $this->isYearly() ? (int) round($this->amount / 12) : $this->amount;
    }

    public function formattedAmount(): string
    {
        return self::money($this->amount, $this->currency);
    }

    public function formattedMonthlyAmount(): string
    {
        return self::money($this->monthlyAmount(), $this->currency);
    }

    public function label(): string
    {
        return $this->isYearly() ? __('Annuel') : __('Mensuel');
    }

    public function perInterval(): string
    {
        return $this->isYearly() ? __('par an') : __('par mois');
    }

    /**
     * Percentage saved by paying yearly instead of twelve times this monthly plan.
     */
    public function savingsComparedTo(Plan $monthly): int
    {
        $twelveMonths = $monthly->amount * 12;

        if (! $this->isYearly() || $twelveMonths <= 0 || $this->amount >= $twelveMonths) {
            return 0;
        }

        return (int) round(($twelveMonths - $this->amount) / $twelveMonths * 100);
    }

    public static function money(int $cents, string $currency = 'eur'): string
    {
        return (string) Number::currency($cents / 100, strtoupper($currency), app()->getLocale().'_BE');
    }
}
