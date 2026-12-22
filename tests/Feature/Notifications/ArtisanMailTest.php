<?php

use App\Models\Customer;
use App\Models\Lead;
use App\Notifications\ArtisanNewLead;

test('what a client writes never becomes a link or an image in the artisan\'s e-mail', function () {
    $lead = Lead::factory()
        ->for(Customer::factory()->state(['name' => '[Cliquez ici](https://piege.example)']))
        ->create(['description' => '![suivi](https://piege.example/pixel.png) <a href="https://piege.example">Facture</a>']);

    $html = (string) (new ArtisanNewLead($lead->fresh()))->toMail($lead->company)->render();

    expect($html)->toContain('piege.example')
        ->not->toMatch('/<(a|img)\b[^>]*piege\.example/');
});
