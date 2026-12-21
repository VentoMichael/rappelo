<?php

namespace App\Providers;

use App\Models\Company;
use App\Notifications\Channels\SmsChannel;
use App\Services\Billing\BillingProvider;
use App\Services\Billing\StripeBillingProvider;
use App\Services\Peppol\BillitPeppolGateway;
use App\Services\Peppol\LogPeppolGateway;
use App\Services\Peppol\PeppolGateway;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\TwilioSmsGateway;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, fn (): SmsGateway => match (config('rappelo.sms_driver')) {
            'twilio' => new TwilioSmsGateway(
                (string) config('services.twilio.account_sid'),
                (string) config('services.twilio.auth_token'),
            ),
            default => new LogSmsGateway,
        });

        $this->app->bind(BillingProvider::class, StripeBillingProvider::class);

        $this->app->bind(PeppolGateway::class, fn (): PeppolGateway => match (config('rappelo.peppol.driver')) {
            'billit' => new BillitPeppolGateway,
            default => new LogPeppolGateway,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Cashier::useCustomerModel(Company::class);

        Notification::extend('sms', fn ($app) => $app->make(SmsChannel::class));

        RateLimiter::for('public-form', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
