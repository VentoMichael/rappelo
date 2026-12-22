<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Websites separated by commas. They end up in a security header, so nothing
 * but plain domain names may go through.
 */
class WebsiteDomains implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (self::parse((string) $value) as $domain) {
            if (preg_match('/^(\*\.)?([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/D', $domain) !== 1) {
                $fail(__('« :domain » n\'est pas une adresse de site valable (exemple : www.monsite.be).', ['domain' => $domain]));

                return;
            }
        }
    }

    /**
     * "https://www.site.be/contact, autre.be" → ["www.site.be", "autre.be"]
     *
     * @return list<string>
     */
    public static function parse(string $value): array
    {
        $domains = array_map(
            fn (string $domain): string => (string) preg_replace('#^https?://|/.*$#', '', mb_strtolower(trim($domain))),
            explode(',', $value),
        );

        return array_values(array_unique(array_filter($domains)));
    }
}
