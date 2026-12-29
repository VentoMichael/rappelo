<?php

namespace App\Console\Commands;

use App\Actions\Companies\AssignRappeloNumber;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('rappelo:assign-numbers')]
#[Description('Give free Rappelo numbers to the artisans who wait for one')]
class AssignNumbers extends Command
{
    public function handle(AssignRappeloNumber $assignRappeloNumber): int
    {
        $this->info("{$assignRappeloNumber->toWaitingCompanies()} numéro(s) attribué(s).");

        return self::SUCCESS;
    }
}
