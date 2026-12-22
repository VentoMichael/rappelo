<?php

use App\Rules\BelgianMobile;
use App\Rules\BelgianVatNumber;
use App\Rules\ValidPhoneNumber;
use App\Rules\WebsiteDomains;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;

test('only usable values are accepted', function (ValidationRule $rule, mixed $value, bool $isValid) {
    expect(Validator::make(['value' => $value], ['value' => [$rule]])->passes())->toBe($isValid);
})->with([
    'a mobile' => [new BelgianMobile, '0470 12 34 56', true],
    'an international mobile' => [new BelgianMobile, '+32470123456', true],
    'a landline is not a mobile' => [new BelgianMobile, '04 234 56 78', false],
    'a French mobile' => [new BelgianMobile, '+33612345678', false],
    'a list instead of a mobile' => [new BelgianMobile, ['0470123456'], false],
    'a landline is a phone number' => [new ValidPhoneNumber, '04 234 56 78', true],
    'words are not a phone number' => [new ValidPhoneNumber, 'appelez-moi', false],
    'a VAT number' => [new BelgianVatNumber, 'BE 0403.170.701', true],
    'a VAT number with a wrong check digit' => [new BelgianVatNumber, 'BE0403170702', false],
    'a Dutch VAT number' => [new BelgianVatNumber, 'NL123456789B01', false],
    'websites' => [new WebsiteDomains, 'https://www.dupont.be/contact, *.dupont.be', true],
    'a header slipped into a website' => [new WebsiteDomains, "dupont.be; script-src 'unsafe-inline'", false],
    'every website at once' => [new WebsiteDomains, '*', false],
]);
