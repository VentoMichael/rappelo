<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\LeadPhotoController;
use App\Http\Controllers\LoginLinkController;
use App\Http\Controllers\MagicLinkController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\StopImpersonationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('connexion/par-email', [LoginLinkController::class, 'create'])->name('login-link.create');
    Route::post('connexion/par-email', [LoginLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login-link.store');
});

Route::get('connexion/lien/{user}/{lead?}', MagicLinkController::class)
    ->middleware(['signed', 'throttle:10,1'])
    ->name('magic-link');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn () => match (true) {
        auth()->user()?->is_admin && auth()->user()->company_id === null => redirect('/admin'),
        // A new artisan first confirms their phone and forwards their calls.
        auth()->user()?->company?->setup_completed_at === null && auth()->user()?->company?->isOperational() => redirect()->route('app.start'),
        default => redirect()->route('app.leads'),
    })->name('dashboard');
});

Route::post('impersonation/stop', StopImpersonationController::class)
    ->middleware('auth')
    ->name('impersonation.stop');

Route::middleware(['auth', 'verified', 'company'])->prefix('app')->name('app.')->group(function () {
    Route::livewire('abonnement', 'pages::app.subscription')->name('subscription');
    Route::get('export/clients', [ExportController::class, 'customers'])->name('export.customers');
    Route::get('export/demandes', [ExportController::class, 'leads'])->name('export.leads');

    Route::controller(PushSubscriptionController::class)->prefix('notifications')->name('push.')->middleware('throttle:20,1')->group(function () {
        Route::post('appareils', 'store')->name('store');
        Route::delete('appareils', 'destroy')->name('destroy');
        Route::post('essai', 'test')->name('test');
    });

    Route::middleware('operational')->group(function () {
        Route::livewire('/', 'pages::app.leads')->name('leads');
        Route::livewire('demandes/{lead}', 'pages::app.lead')->name('leads.show');
        Route::livewire('agenda', 'pages::app.agenda')->name('agenda');
        Route::livewire('agenda/nouveau', 'pages::app.appointment-create')->name('agenda.create');
        Route::livewire('clients', 'pages::app.customers')->name('customers');
        Route::livewire('clients/{customer}', 'pages::app.customer')->name('customers.show');
        Route::livewire('reglages', 'pages::app.settings')->name('settings');
        Route::livewire('mise-en-route', 'pages::app.start')->name('start');
        Route::livewire('integration', 'pages::app.integration')->name('integration');
        Route::livewire('essais', 'pages::app.testing')->name('testing');

        Route::get('photos/{photo}', LeadPhotoController::class)->name('photos.show');
    });
});

require __DIR__.'/settings.php';
