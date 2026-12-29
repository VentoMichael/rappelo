<?php

use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Notifications\ArtisanNewLead;
use App\Notifications\Billing\NumberActivated;
use Illuminate\Mail\Markdown;

test('what a client writes never becomes a link or an image in the artisan\'s e-mail', function () {
    $lead = Lead::factory()
        ->for(Customer::factory()->state(['name' => '[Cliquez ici](https://piege.example)']))
        ->create(['description' => '![suivi](https://piege.example/pixel.png) <a href="https://piege.example">Facture</a>']);

    $html = (string) (new ArtisanNewLead($lead->fresh()))->toMail($lead->company)->render();

    expect($html)->toContain('piege.example')
        ->not->toMatch('/<(a|img)\b[^>]*piege\.example/');
});

test('the forwarding code arrives in the e-mail exactly as it must be dialled', function () {
    $company = Company::factory()->create(['twilio_number' => '+32460000001']);
    $mail = (new NumberActivated($company))->toMail($company);

    expect(html_entity_decode(strip_tags((string) $mail->render())))->toContain('**61*+32460000001#')
        ->and(app(Markdown::class)->renderText($mail->markdown, $mail->data())->toHtml())->toContain('**61*+32460000001#');
});
