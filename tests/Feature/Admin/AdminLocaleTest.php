<?php

use App\Models\Company;
use App\Models\User;

test('the admin speaks the language of the signed-in admin', function (string $path) {
    app('translator')->addLines([
        '*.Artisans' => 'Vakmannen',
        '*.Suivi' => 'Opvolging',
        '*.Système' => 'Systeem',
        '*.Réglages globaux' => 'Algemene instellingen',
    ], 'nl');

    $company = Company::factory()->create();

    $this->actingAs(User::factory()->create(['is_admin' => true, 'locale' => 'nl']))
        ->get(str_replace('{company}', (string) $company->id, $path))
        ->assertOk()
        ->assertSeeTextInOrder(['Vakmannen', 'Opvolging', 'Systeem', 'Algemene instellingen'])
        ->assertDontSeeText('Réglages globaux');
})->with([
    '/admin',
    '/admin/companies',
    '/admin/companies/{company}/edit',
    '/admin/invoices',
    '/admin/global-settings',
]);
