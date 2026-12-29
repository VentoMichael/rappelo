<?php

namespace App\Actions\Companies;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\RappeloNumber;
use App\Models\User;
use App\Notifications\Billing\NumberActivated;
use App\Notifications\RappeloNumbersLow;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/**
 * Gives an artisan the next free Rappelo number. Nothing is ever bought here:
 * when the stock runs low, the admins are told.
 */
class AssignRappeloNumber
{
    private const ATTEMPTS = 5;

    /**
     * @return bool whether the artisan has a number now
     */
    public function handle(Company $company): bool
    {
        if ($company->twilio_number !== null) {
            return true;
        }

        if (! $company->canReceiveNumber()) {
            return false;
        }

        $number = $this->take($company);
        $this->warnAdmins();

        if ($number === null) {
            return false;
        }

        AuditLog::record('company.number_assigned', $company, ['number' => $number]);
        $company->notify(new NumberActivated($company));

        return true;
    }

    /**
     * Serves the artisans who wait, first come first served.
     */
    public function toWaitingCompanies(): int
    {
        $served = 0;

        foreach (Company::query()->waitingForNumber()->oldest('id')->get() as $company) {
            if (! $this->handle($company)) {
                break;
            }

            $served++;
        }

        return $served;
    }

    private function take(Company $company): ?string
    {
        foreach (range(1, self::ATTEMPTS) as $ignored) {
            $number = RappeloNumber::query()->available()->oldest('id')->value('number');

            if ($number === null) {
                return null;
            }

            try {
                $company->update(['twilio_number' => $number]);

                return $number;
            } catch (UniqueConstraintViolationException) {
                // Another artisan took this number at the same moment: try the next one.
                $company->refresh();
            }
        }

        return null;
    }

    /**
     * At most one e-mail a day while the stock is low, and one more once it is empty.
     */
    private function warnAdmins(): void
    {
        $available = RappeloNumber::query()->available()->count();

        if ($available > config('rappelo.numbers.low_stock')) {
            return;
        }

        if (Cache::add('rappelo-numbers-warning:'.($available === 0 ? 'empty' : 'low'), true, now()->addDay())) {
            Notification::send(User::query()->where('is_admin', true)->get(), new RappeloNumbersLow(
                $available,
                Company::query()->waitingForNumber()->count(),
            ));
        }
    }
}
