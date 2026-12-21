<?php

namespace App\Filament\Widgets;

use App\Enums\CompanyStatus;
use App\Models\Call;
use App\Models\Company;
use App\Models\Lead;
use App\Models\MessageLog;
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
        $monthlyRecurringRevenue = ($active + $pastDue) * (int) config('rappelo.billing.monthly_price');

        $telecomCost = (float) MessageLog::query()
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('cost');

        return [
            Stat::make('Revenu mensuel (HTVA)', Number::currency($monthlyRecurringRevenue, 'EUR', 'fr_BE'))
                ->description($active.' abonné'.($active > 1 ? 's' : '').($pastDue > 0 ? " · {$pastDue} en retard de paiement" : ''))
                ->color($pastDue > 0 ? 'warning' : 'success'),
            Stat::make('Artisans en essai', (string) $trialing)
                ->description('Essai gratuit de '.config('rappelo.trial_days').' jours'),
            Stat::make('Aujourd\'hui', Call::query()->whereDate('created_at', today())->count().' appels · '.Lead::query()->whereDate('created_at', today())->count().' demandes')
                ->description('Appels manqués et demandes reçues'),
            Stat::make('Coût SMS du mois', Number::currency($telecomCost, 'EUR', 'fr_BE'))
                ->description(MessageLog::query()->where('channel', 'sms')->where('created_at', '>=', now()->startOfMonth())->count().' SMS envoyés'),
        ];
    }
}
