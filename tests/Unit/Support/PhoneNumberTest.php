<?php

use App\Enums\CallerType;
use App\Support\PhoneNumber;

test('Belgian numbers are normalised to E.164', function (string $input, ?string $expected) {
    expect(PhoneNumber::normalize($input))->toBe($expected);
})->with([
    ['0470 12 34 56', '+32470123456'],
    ['+32 470/12.34.56', '+32470123456'],
    ['0032470123456', '+32470123456'],
    ['+32 (0)470 12 34 56', '+32470123456'],
    ['470 12 34 56', '+32470123456'],
    ['04 234 56 78', '+3242345678'],
    ['anonymous', null],
    ['', null],
    ['abc', null],
]);

test('caller types are detected', function (string $number, CallerType $type) {
    expect(PhoneNumber::type($number))->toBe($type);
})->with([
    ['+32470123456', CallerType::Mobile],
    ['+32456123456', CallerType::Mobile],
    ['+3242345678', CallerType::Landline],
    ['+33612345678', CallerType::Foreign],
    ['restricted', CallerType::Hidden],
]);

test('numbers are formatted the Belgian way', function () {
    expect(PhoneNumber::format('+32470123456'))->toBe('0470 12 34 56')
        ->and(PhoneNumber::format(null))->toBe('Numéro masqué');
});
