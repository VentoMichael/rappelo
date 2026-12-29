<?php

test('each legal page exists in each language', function (string $route, string $locale, string $title) {
    $this->get(route($route, ['lang' => $locale]))
        ->assertOk()
        ->assertSee('lang="'.$locale.'"', false)
        ->assertSee($title);
})->with([
    ['legal.privacy', 'fr', 'Politique de confidentialité'],
    ['legal.privacy', 'nl', 'Privacybeleid'],
    ['legal.privacy', 'en', 'Privacy policy'],
    ['legal.terms', 'fr', 'Conditions générales'],
    ['legal.terms', 'nl', 'Algemene voorwaarden'],
    ['legal.terms', 'en', 'Terms and conditions'],
    ['legal.notice', 'fr', 'Mentions légales'],
    ['legal.notice', 'nl', 'Juridische informatie'],
    ['legal.notice', 'en', 'Legal notice'],
]);

test('the company details come from the settings, and a missing one is shown as missing', function () {
    config([
        'rappelo.peppol.seller' => ['name' => 'Rappelo SRL', 'vat_number' => 'BE0123456749', 'address' => 'Rue Neuve 1', 'postcode' => '4000', 'city' => 'Liège', 'email' => 'info@rappelo.test', 'iban' => null],
        'rappelo.legal.host' => null,
    ]);

    $this->get(route('legal.notice', ['lang' => 'fr']))
        ->assertSee('Rappelo SRL')
        ->assertSee('BE0123456749')
        ->assertSee('mailto:info@rappelo.test', false)
        ->assertSeeInOrder(['Hébergement', 'à compléter']);
});
