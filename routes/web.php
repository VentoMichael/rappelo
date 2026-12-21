<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\LeadPhotoController;
use App\Http\Controllers\MagicLinkController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('connexion/lien/{user}/{lead?}', MagicLinkController::class)
    ->middleware(['signed', 'throttle:10,1'])
    ->name('magic-link');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn () => redirect()->route('app.leads'))->name('dashboard');
});

Route::middleware(['auth', 'verified', 'company'])->prefix('app')->name('app.')->group(function () {
    Route::livewire('abonnement', 'pages::app.subscription')->name('subscription');

    Route::middleware('operational')->group(function () {
        Route::livewire('/', 'pages::app.leads')->name('leads');
        Route::livewire('demandes/{lead}', 'pages::app.lead')->name('leads.show');
        Route::livewire('agenda', 'pages::app.agenda')->name('agenda');
        Route::livewire('clients', 'pages::app.customers')->name('customers');
        Route::livewire('clients/{customer}', 'pages::app.customer')->name('customers.show');
        Route::livewire('reglages', 'pages::app.settings')->name('settings');
        Route::livewire('integration', 'pages::app.integration')->name('integration');

        Route::get('photos/{photo}', LeadPhotoController::class)->name('photos.show');
        Route::get('export/clients', [ExportController::class, 'customers'])->name('export.customers');
        Route::get('export/demandes', [ExportController::class, 'leads'])->name('export.leads');
    });
});

require __DIR__.'/settings.php';
