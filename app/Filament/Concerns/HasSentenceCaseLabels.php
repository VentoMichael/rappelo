<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Str;

/**
 * French titles use sentence case ("Tâches en échec"), not Filament's
 * English-style Title Case ("Tâches En Échec").
 */
trait HasSentenceCaseLabels
{
    public static function getTitleCaseModelLabel(): string
    {
        return Str::ucfirst(static::getModelLabel());
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return Str::ucfirst(static::getPluralModelLabel());
    }
}
