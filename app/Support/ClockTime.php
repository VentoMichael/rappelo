<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\App;

/**
 * A time as people write it in Belgium: 9h30 in French, 9u30 in Dutch, 9:30 in English.
 */
class ClockTime
{
    public static function format(CarbonInterface $time): string
    {
        return $time->format(match (App::getLocale()) {
            'nl' => 'G\ui',
            'en' => 'G:i',
            default => 'G\hi',
        });
    }
}
