<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The languages Rappelo speaks: French, Dutch and English.
 */
class Locales
{
    public const DEFAULT = 'fr';

    /** @var array<string, string> */
    public const SUPPORTED = [
        'fr' => 'Français',
        'nl' => 'Nederlands',
        'en' => 'English',
    ];

    /**
     * Text-to-speech voice and language for the message callers hear.
     *
     * @var array<string, array{voice: string, language: string}>
     */
    public const VOICES = [
        'fr' => ['voice' => 'Polly.Lea', 'language' => 'fr-FR'],
        'nl' => ['voice' => 'Polly.Lotte', 'language' => 'nl-NL'],
        'en' => ['voice' => 'Polly.Amy', 'language' => 'en-GB'],
    ];

    /**
     * Translate a sentence stored in code (a constant or config value). A key that
     * happens to match a translation group would return an array: keep the key then.
     *
     * @param  array<string, string>  $replace
     */
    public static function text(string $key, array $replace = []): string
    {
        $line = __($key, $replace);

        return is_string($line) ? $line : $key;
    }

    public static function isSupported(mixed $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, self::SUPPORTED);
    }

    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_keys(self::SUPPORTED);
    }

    /**
     * The browser's favourite supported language, or null when its Accept-Language
     * header names none of them (then the artisan's language applies).
     */
    public static function fromBrowser(Request $request): ?string
    {
        foreach ($request->getLanguages() as $language) {
            $code = strtolower(substr($language, 0, 2));

            if (self::isSupported($code)) {
                return $code;
            }
        }

        return null;
    }

    /**
     * @return array{voice: string, language: string}
     */
    public static function voice(string $locale): array
    {
        return self::VOICES[$locale] ?? self::VOICES[self::DEFAULT];
    }
}
