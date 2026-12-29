<?php

use App\Support\ClockTime;
use Illuminate\Support\Facades\Date;

test('a time is written the way each language writes it', function (string $locale, string $expected) {
    app()->setLocale($locale);

    expect(ClockTime::format(Date::parse('2026-12-22 09:05')))->toBe($expected);
})->with([
    'French' => ['fr', '9h05'],
    'Dutch' => ['nl', '9u05'],
    'English' => ['en', '9:05'],
]);
