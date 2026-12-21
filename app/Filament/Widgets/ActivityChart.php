<?php

namespace App\Filament\Widgets;

use App\Models\Call;
use App\Models\Lead;
use Carbon\CarbonPeriod;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ActivityChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public function getHeading(): string
    {
        return __('Activité des 30 derniers jours');
    }

    protected function getData(): array
    {
        $days = CarbonPeriod::create(today()->subDays(29), today());
        $labels = [];

        foreach ($days as $day) {
            $labels[] = $day->format('d/m');
        }

        return [
            'datasets' => [
                [
                    'label' => __('Demandes'),
                    'data' => $this->dailyCounts(Lead::query(), $days),
                    'borderColor' => '#2563eb',
                    'backgroundColor' => 'rgba(37, 99, 235, 0.1)',
                    'fill' => true,
                ],
                [
                    'label' => __('Appels manqués'),
                    'data' => $this->dailyCounts(Call::query(), $days),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.1)',
                    'fill' => true,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @return list<int>
     */
    private function dailyCounts(Builder $query, CarbonPeriod $days): array
    {
        $counts = $query
            ->where('created_at', '>=', today()->subDays(29))
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $series = [];

        foreach ($days as $day) {
            $series[] = (int) ($counts[$day->toDateString()] ?? 0);
        }

        return $series;
    }
}
