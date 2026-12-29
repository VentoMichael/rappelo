<?php

namespace App\Filament\Pages;

use App\Support\LaunchCheck;
use App\Support\LaunchChecklist;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * The launch checklist, for an admin who does not use the command line.
 */
class LaunchStatus extends Page
{
    protected string $view = 'filament.pages.launch-status';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static string|UnitEnum|null $navigationGroup = 'system';

    protected static ?int $navigationSort = 0;

    public static function getNavigationLabel(): string
    {
        return __('Prêt à vendre ?');
    }

    public static function getNavigationBadge(): ?string
    {
        $missing = count(app(LaunchChecklist::class)->missing());

        return $missing > 0 ? (string) $missing : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public function getTitle(): string
    {
        return __('Prêt à vendre ?');
    }

    public function missingCount(): int
    {
        return count(app(LaunchChecklist::class)->missing());
    }

    /**
     * @return Collection<string, Collection<int, LaunchCheck>>
     */
    public function groups(): Collection
    {
        return collect(app(LaunchChecklist::class)->all())->groupBy(fn (LaunchCheck $check): string => $check->group);
    }
}
