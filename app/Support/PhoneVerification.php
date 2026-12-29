<?php

namespace App\Support;

use App\Actions\Companies\AssignRappeloNumber;
use App\Enums\PhoneCodeResult;
use App\Models\Company;
use App\Notifications\PhoneCode;
use App\Services\Sms\SmsFailed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Proves that the artisan holds the phone they typed, with a code sent by SMS.
 * Until then their account cannot text anyone.
 */
class PhoneVerification
{
    private const MINUTES_VALID = 10;

    private const GUESSES = 5;

    private const CODES_PER_HOUR = 4;

    private const CODES_PER_PHONE_AND_DAY = 6;

    public function __construct(private readonly AssignRappeloNumber $assignRappeloNumber) {}

    /**
     * Sends a new code, which replaces the previous one.
     */
    public function send(Company $company): PhoneCodeResult
    {
        if (! PhoneNumber::isBelgianMobile($company->phone)) {
            return PhoneCodeResult::NotMobile;
        }

        // Counted per company and per phone: nobody can flood someone else's phone from several accounts.
        $limits = [
            'phone-code:company:'.$company->id => [self::CODES_PER_HOUR, 3600],
            'phone-code:phone:'.$company->phone => [self::CODES_PER_PHONE_AND_DAY, 86400],
        ];

        foreach ($limits as $key => [$attempts]) {
            if (RateLimiter::tooManyAttempts($key, $attempts)) {
                return PhoneCodeResult::TooMany;
            }
        }

        if (! $company->canSendVerificationSms()) {
            return PhoneCodeResult::Failed;
        }

        foreach ($limits as $key => [, $seconds]) {
            RateLimiter::hit($key, $seconds);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Notification::route('sms', $company->phone)->notifyNow((new PhoneCode($company, $code))->locale($company->preferredLocale()));
        } catch (SmsFailed) {
            // Already logged by the SMS channel.
            return PhoneCodeResult::Failed;
        }

        Cache::put($this->key($company), ['phone' => $company->phone, 'hash' => Hash::make($code)], now()->addMinutes(self::MINUTES_VALID));
        RateLimiter::clear($this->guessKey($company));

        return PhoneCodeResult::Sent;
    }

    public function isPending(Company $company): bool
    {
        return (Cache::get($this->key($company))['phone'] ?? null) === $company->phone;
    }

    public function confirm(Company $company, string $code): bool
    {
        $pending = Cache::get($this->key($company));

        if ($pending === null || $pending['phone'] !== $company->phone) {
            return false;
        }

        if (! RateLimiter::attempt($this->guessKey($company), self::GUESSES, fn (): bool => true, self::MINUTES_VALID * 60)) {
            Cache::forget($this->key($company));

            return false;
        }

        if (! Hash::check($code, $pending['hash'])) {
            return false;
        }

        Cache::forget($this->key($company));
        $this->markVerified($company);

        return true;
    }

    /**
     * Also used by the admin, who has the artisan on the phone.
     */
    public function markVerified(Company $company): void
    {
        $company->update(['verified_phone' => $company->phone]);
        $this->assignRappeloNumber->handle($company);
    }

    private function key(Company $company): string
    {
        return 'phone-code:'.$company->id;
    }

    private function guessKey(Company $company): string
    {
        return 'phone-code:guess:'.$company->id;
    }
}
