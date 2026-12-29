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

test('numbers are formatted the Belgian way', function (?string $number, string $formatted) {
    expect(PhoneNumber::format($number))->toBe($formatted);
})->with([
    'mobile' => ['+32470123456', '0470 12 34 56'],
    'Liège' => ['+3242345678', '04 234 56 78'],
    'Brussels' => ['+3225551234', '02 555 12 34'],
    'Namur' => ['+3281234567', '081 23 45 67'],
    'free number' => ['+3280012345', '0800 12 345'],
    'premium number' => ['+3290212345', '0902 12 345'],
    'foreign' => ['+33612345678', '+33612345678'],
    'hidden' => [null, 'Numéro masqué'],
]);
