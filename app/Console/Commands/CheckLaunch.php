<?php

namespace App\Console\Commands;

use App\Support\LaunchCheck;
use App\Support\LaunchChecklist;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('rappelo:check')]
#[Description('List what is still missing before Rappelo can be sold')]
class CheckLaunch extends Command
{
    public function handle(LaunchChecklist $launchChecklist): int
    {
        foreach (collect($launchChecklist->all())->groupBy(fn (LaunchCheck $check): string => $check->group) as $group => $checks) {
            $this->newLine();
            $this->line("<options=bold>{$group}</>");

            foreach ($checks as $check) {
                $this->line(match (true) {
                    $check->passes => "  <fg=green>✓</> {$check->label}",
                    $check->isBlocking => "  <fg=red>✗</> {$check->label}\n      <fg=gray>{$check->help}</>",
                    default => "  <fg=yellow>!</> {$check->label}\n      <fg=gray>{$check->help}</>",
                });
            }
        }

        $missing = count($launchChecklist->missing());
        $this->newLine();

        if ($missing > 0) {
            $this->error(" {$missing} point(s) à régler avant de vendre. ");

            return self::FAILURE;
        }

        $this->info('Tout est prêt : vous pouvez vendre.');

        return self::SUCCESS;
    }
}
