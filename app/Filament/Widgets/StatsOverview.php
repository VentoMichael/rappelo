<?php

namespace App\Filament\Widgets;

use App\Enums\CompanyStatus;
use App\Enums\MessageStatus;
use App\Filament\Resources\RappeloNumbers\RappeloNumberResource;
use App\Models\Call;
use App\Models\Company;
use App\Models\Lead;
use App\Models\MessageLog;
use App\Models\RappeloNumber;
use App\Services\Billing\Plan;
use App\Services\Billing\Pricing;
use App\Services\Billing\StripeBillingProvider;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $statusCounts = Company::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $active = (int) ($statusCounts[CompanyStatus::Active->value] ?? 0);
        $trialing = (int) ($statusCounts[CompanyStatus::Trialing->value] ?? 0);
        $pastDue = (int) ($statusCounts[CompanyStatus::PastDue->value] ?? 0);
        $monthlyRecurringRevenue = $this->monthlyRecurringRevenue(app(Pricing::class));

        $telecomCost = (float) MessageLog::query()
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('cost');

        $freeNumbers = RappeloNumber::query()->available()->count();
        $waiting = Company::query()->waitingForNumber()->count();

        $subscribers = trans_choice(':count abonné|:count abonnés', $active, ['count' => $active]);

        return [
            Stat::make(__('Revenu mensuel (HTVA)'), Number::currency($monthlyRecurringRevenue, 'EUR', app()->getLocale().'_BE'))
                ->description($pastDue > 0
                    ? __(':subscribers · :count en retard de paiement', ['subscribers' => $subscribers, 'count' => $pastDue])
                    : $subscribers)
                ->color($pastDue > 0 ? 'warning' : 'success'),
            Stat::make(__('Artisans en essai'), (string) $trialing)
                ->description(__('Essai gratuit de :days jours', ['days' => config('rappelo.trial_days')])),
            Stat::make(__('Numéros Rappelo libres'), (string) $freeNumbers)
                ->description($waiting > 0
                    ? trans_choice(':count artisan attend un numéro|:count artisans attendent un numéro', $waiting, ['count' => $waiting])
                    : ($freeNumbers <= config('rappelo.numbers.low_stock') ? __('Stock bas : ajoutez des numéros') : __('Aucun artisan n\'attend')))
                ->color(match (true) {
                    $waiting > 0 => 'danger',
                    $freeNumbers <= config('rappelo.numbers.low_stock') => 'warning',
                    default => 'success',
                })
                ->url(RappeloNumberResource::getUrl()),
            Stat::make(__('Aujourd\'hui'), __(':calls appels · :leads demandes', [
                'calls' => Call::query()->whereDate('created_at', today())->count(),
                'leads' => Lead::query()->whereDate('created_at', today())->count(),
            ]))
                ->description(__('Appels manqués et demandes reçues')),
            Stat::make(__('Coût SMS du mois'), Number::currency($telecomCost, 'EUR', app()->getLocale().'_BE'))
                ->description(__(':count SMS envoyés', [
                    'count' => MessageLog::query()->where('channel', 'sms')->where('status', MessageStatus::Sent)->where('created_at', '>=', now()->startOfMonth())->count(),
                ])),
        ];
    }

    /**
     * Each paying artisan counts for the monthly share of their plan (a yearly
     * plan counts for a twelfth), or the monthly price when the plan is unknown.
     */
    private function monthlyRecurringRevenue(Pricing $pricing): float
    {
        $plans = collect($pricing->plans())->keyBy(fn (Plan $plan): string => $plan->id);
        $monthly = $pricing->monthly();

        $cents = Company::query()
            ->whereIn('status', [CompanyStatus::Active, CompanyStatus::PastDue])
            ->with('subscriptions')
            ->get()
            ->sum(fn (Company $company): int => ($plans->get((string) $company->subscription(StripeBillingProvider::SUBSCRIPTION)?->stripe_price) ?? $monthly)->monthlyAmount());

        return $cents / 100;
    }
}
