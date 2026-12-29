<?php

use App\Http\Controllers\LegalController;
use App\Http\Controllers\PublicLeadFormController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\VoiceWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
|
| No session, no CSRF token: these pages must work inside an iframe on the
| artisan's site and from links in SMS. See bootstrap/app.php.
|
*/

Route::controller(PublicLeadFormController::class)->group(function () {
    Route::get('d/{company:slug}', 'show')->name('public.form');
    Route::post('d/{company:slug}', 'store')->middleware('throttle:public-form')->name('public.form.store');
    Route::get('embed/{company:slug}', 'embed')->name('public.embed');
    Route::post('embed/{company:slug}', 'storeEmbed')->middleware('throttle:public-form')->name('public.embed.store');
});

Route::controller(TrackingController::class)->prefix('suivi/{token}')->group(function () {
    Route::get('/', 'show')->name('tracking.show');
    Route::post('creneau', 'chooseSlot')->middleware('throttle:public-form')->name('tracking.choose');
    Route::post('presence', 'confirmPresence')->middleware('throttle:public-form')->name('tracking.confirm');
    Route::post('deplacer', 'reschedule')->middleware('throttle:public-form')->name('tracking.reschedule');
    Route::post('annuler', 'cancel')->middleware('throttle:public-form')->name('tracking.cancel');
    Route::get('rendez-vous.ics', 'calendar')->name('tracking.calendar');
});

Route::controller(VoiceWebhookController::class)->prefix('webhooks/voice')->middleware('twilio')->group(function () {
    Route::post('/', 'shared')->name('webhooks.voice.shared');
    Route::post('{company}', 'company')->name('webhooks.voice');
});

Route::controller(LegalController::class)->name('legal.')->group(function () {
    Route::get('confidentialite', 'privacy')->name('privacy');
    Route::get('conditions', 'terms')->name('terms');
    Route::get('mentions-legales', 'notice')->name('notice');
});
