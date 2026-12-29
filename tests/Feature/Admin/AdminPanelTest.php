<?php

use App\Enums\CompanyStatus;
use App\Filament\Pages\GlobalSettings;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Jobs\HandleMissedCall;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Billing\WelcomeArtisan;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

function admin(): User
{
    return User::factory()->create(['is_admin' => true]);
}

test('artisans cannot open the admin', function () {
    $this->actingAs(User::factory()->forCompany()->create())
        ->get('/admin')
        ->assertForbidden();
});

test('every admin page renders', function (string $path) {
    $company = Company::factory()->create();
    User::factory()->forCompany($company)->create();

    $this->actingAs(admin())
        ->get(str_replace('{company}', (string) $company->id, $path))
        ->assertOk();
})->with([
    '/admin',
    '/admin/companies',
    '/admin/companies/{company}/edit',
    '/admin/invoices',
    '/admin/calls',
    '/admin/message-logs',
    '/admin/failed-jobs',
    '/admin/audit-logs',
    '/admin/global-settings',
    '/admin/numbers',
    '/admin/launch-status',
]);

test('an admin installs an artisan with their trade services and a welcome email', function () {
    Notification::fake();
    $this->actingAs(admin());

    Livewire::test(ListCompanies::class)
        ->callAction('installArtisan', data: [
            'company_name' => 'Électricité Martin',
            'trade' => 'electricien',
            'name' => 'Paul Martin',
            'email' => 'paul@example.com',
            'phone' => '0470 12 34 56',
            'send_welcome' => true,
        ])
        ->assertHasNoFormErrors();

    $user = User::query()->where('email', 'paul@example.com')->firstOrFail();

    expect($user->company->status)->toBe(CompanyStatus::Trialing)
        ->and($user->company->serviceTypes()->withoutGlobalScopes()->count())->toBeGreaterThan(0)
        ->and(AuditLog::query()->where('action', 'company.installed')->exists())->toBeTrue();
    Notification::assertSentTo($user, WelcomeArtisan::class);
});

test('an admin suspends and reactivates an artisan', function () {
    $company = Company::factory()->create();
    $this->actingAs(admin());

    Livewire::test(ListCompanies::class)->callAction(TestAction::make('suspend')->table($company));
    expect($company->refresh()->status)->toBe(CompanyStatus::Suspended);

    Livewire::test(ListCompanies::class)->callAction(TestAction::make('reactivate')->table($company));
    expect($company->refresh()->status)->toBe(CompanyStatus::Active)
        ->and(AuditLog::query()->where('company_id', $company->id)->pluck('action')->all())
        ->toBe(['company.suspended', 'company.reactivated']);
});

test('extending a trial starts from its current end date', function () {
    $this->freezeSecond();
    $company = Company::factory()->create(['trial_ends_at' => now()->addDays(5)]);
    $this->actingAs(admin());

    Livewire::test(ListCompanies::class)->callAction(TestAction::make('extendTrial')->table($company), data: ['days' => 30]);

    expect($company->refresh()->trial_ends_at->equalTo(now()->addDays(35)))->toBeTrue();
});

test('the missed call simulator only accepts a Belgian mobile', function () {
    Queue::fake();
    $company = Company::factory()->create();
    $this->actingAs(admin());

    Livewire::test(ListCompanies::class)
        ->callAction(TestAction::make('simulateMissedCall')->table($company), data: ['phone' => '02 123 45 67'])
        ->assertHasFormErrors(['phone']);
    Queue::assertNothingPushed();

    Livewire::test(ListCompanies::class)
        ->callAction(TestAction::make('simulateMissedCall')->table($company), data: ['phone' => '0470 12 34 56'])
        ->assertHasNoFormErrors();
    Queue::assertPushed(HandleMissedCall::class, fn (HandleMissedCall $job): bool => $job->from === '+32470123456');
});

test('an admin can act as an artisan and come back', function () {
    $admin = admin();
    $company = Company::factory()->create();
    $artisan = User::factory()->forCompany($company)->create();
    $this->actingAs($admin);

    Livewire::test(ListCompanies::class)->callAction(TestAction::make('impersonate')->table($company));

    $this->assertAuthenticatedAs($artisan);
    expect(session('impersonator_id'))->toBe($admin->id);

    $this->withSession(['impersonator_id' => $admin->id])
        ->get(route('app.leads'))
        ->assertSee('Revenir à l\'admin');

    $this->post(route('impersonation.stop'))->assertRedirect('/admin/companies');
    $this->assertAuthenticatedAs($admin);
    expect(AuditLog::query()->pluck('action')->all())->toBe(['company.impersonated', 'company.impersonation_stopped']);
});

test('an artisan cannot use the impersonation return route to become admin', function () {
    $this->actingAs(User::factory()->forCompany()->create())
        ->withSession(['impersonator_id' => User::factory()->forCompany()->create()->id])
        ->post(route('impersonation.stop'))
        ->assertForbidden();
});

test('the global kill switch stops every SMS', function () {
    $this->actingAs(admin());
    $company = Company::factory()->create();

    Livewire::test(GlobalSettings::class)->callAction('disableSms');

    expect(Setting::get(Setting::SMS_ENABLED))->toBeFalse()
        ->and($company->canSendMessages())->toBeFalse();

    Livewire::test(GlobalSettings::class)->callAction('enableSms');

    expect($company->canSendMessages())->toBeTrue();
});

test('the global daily cap lowers each artisan cap', function () {
    $this->actingAs(admin());
    $company = Company::factory()->create(['sms_daily_cap' => 30]);

    Livewire::test(GlobalSettings::class)->callAction('dailyCap', data: ['cap' => 5]);

    expect($company->effectiveDailySmsCap())->toBe(5);
});

test('admins sign in on the normal login page, which asks for the two-factor code', function () {
    $this->get('/admin')->assertRedirect(route('login'));
    $this->get('/admin/login')->assertNotFound();
});

test('the admin cannot be shown inside another site', function () {
    $this->actingAs(admin())
        ->get('/admin')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'")
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});
