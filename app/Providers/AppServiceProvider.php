<?php

namespace App\Providers;

use App\Http\Middleware\EnsureCompanyIsOperational;
use App\Http\Middleware\EnsureUserHasCompany;
use App\Models\Company;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\TaskFailed;
use App\Services\Billing\BillingProvider;
use App\Services\Billing\StripeBillingProvider;
use App\Services\Peppol\BillitPeppolGateway;
use App\Services\Peppol\LogPeppolGateway;
use App\Services\Peppol\PeppolGateway;
use App\Services\Sms\RedirectedSmsGateway;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsManager;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SmsManager::class);
        $this->app->bind(SmsGateway::class, function (Application $app): SmsGateway {
            $sms = $app->make(SmsManager::class);

            return $app->isLocal() && ! $sms->isSimulated()
                ? new RedirectedSmsGateway($sms->driver(), PhoneNumber::normalize(config('rappelo.test.phone')))
                : $sms->driver();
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

        // `composer run dev` also runs the scheduler, so appointment reminders leave on time.
        DevCommands::artisan('schedule:work', 'schedule');

        // Livewire checks these again on every action, not only when the page opens.
        Livewire::addPersistentMiddleware([
            AuthenticateSession::class,
            EnsureEmailIsVerified::class,
            EnsureUserHasCompany::class,
            EnsureCompanyIsOperational::class,
        ]);

        // A message that never left must not wait until someone opens the admin.
        Queue::failing(function (JobFailed $event): void {
            if ($this->app->isProduction() && Cache::add('rappelo-task-failed', true, now()->addHour())) {
                rescue(fn () => Notification::send(User::query()->where('is_admin', true)->get(), new TaskFailed(class_basename($event->job->resolveName()))));
            }
        });

        // Like real SMS, real e-mails sent from a development machine only reach the developer.
        if ($this->app->isLocal() && filled(config('rappelo.test.email')) && ! in_array(config('mail.default'), ['log', 'array'], true)) {
            Mail::alwaysTo(config('rappelo.test.email'));
        }

        // Clients write part of our e-mails: their text must not turn into links or images.
        Markdown::withSecuredEncoding();

        RateLimiter::for('public-form', fn (Request $request): array => [
            Limit::perMinute(10)->by('minute:'.$request->ip()),
            Limit::perHour(60)->by('hour:'.$request->ip()),
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Hidden N+1 queries and mistyped attributes fail while developing, never for a client.
        Model::shouldBeStrict(! app()->isProduction());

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
