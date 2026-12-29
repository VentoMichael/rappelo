<?php

namespace App\Support;

use App\Enums\CallerType;

class PhoneNumber
{
    /**
     * Values telephony providers send when the caller hides their number.
     *
     * @var list<string>
     */
    private const HIDDEN_VALUES = ['', 'anonymous', 'restricted', 'unknown', 'private', 'unavailable', '+266696687', '+7378742833', '+2562533', '+86282452253'];

    /**
     * Normalise a Belgian or international number to E.164 (+32470123456).
     * Returns null when the value cannot be a phone number.
     */
    public static function normalize(?string $number): ?string
    {
        if ($number === null || in_array(strtolower(trim($number)), self::HIDDEN_VALUES, true)) {
            return null;
        }

        $digits = preg_replace('/[^\d+]/', '', $number) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = '+'.substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '+32'.substr($digits, 1);
        } elseif (preg_match('/^4[5-9]\d{7}$/', $digits) === 1) {
            // A Belgian mobile typed without its first zero.
            $digits = '+32'.$digits;
        } elseif (! str_starts_with($digits, '+') && strlen($digits) >= 8) {
            $digits = '+'.$digits;
        }

        // "+32 (0)470 12 34 56": the zero is not dialled after the country code.
        if (str_starts_with($digits, '+320')) {
            $digits = '+32'.substr($digits, 4);
        }

        return preg_match('/^\+\d{8,15}$/', $digits) === 1 ? $digits : null;
    }

    /**
     * Belgian mobile numbers: 0455 to 0499, i.e. +32 4xx xx xx xx.
     */
    public static function isBelgianMobile(?string $number): bool
    {
        $normalized = self::normalize($number);

        return $normalized !== null && preg_match('/^\+324(5[5-9]|[6-9]\d)\d{6}$/', $normalized) === 1;
    }

    public static function type(?string $number): CallerType
    {
        $normalized = self::normalize($number);

        return match (true) {
            $normalized === null => CallerType::Hidden,
            self::isBelgianMobile($normalized) => CallerType::Mobile,
            str_starts_with($normalized, '+32') => CallerType::Landline,
            default => CallerType::Foreign,
        };
    }

    /**
     * Human format used in the interface and in SMS: 0470 12 34 56 or 04 234 56 78.
     */
    public static function format(?string $number): string
    {
        $normalized = self::normalize($number);

        if ($normalized === null) {
            return 'Numéro masqué';
        }

        if (! str_starts_with($normalized, '+32')) {
            return $normalized;
        }

        $national = '0'.substr($normalized, 3);

        if (strlen($national) === 10) {
            return preg_replace('/^(\d{4})(\d{2})(\d{2})(\d{2})$/', '$1 $2 $3 $4', $national) ?? $national;
        }

        $landlinePattern = match (true) {
            // Free and premium numbers: 0800 12 345.
            preg_match('/^0(800|90\d)/', $national) === 1 => '/^(\d{4})(\d{2})(\d{3})$/',
            // The four large zones have a short area code: 04 234 56 78.
            preg_match('/^0[2349]/', $national) === 1 => '/^(\d{2})(\d{3})(\d{2})(\d{2})$/',
            default => '/^(\d{3})(\d{2})(\d{2})(\d{2})$/',
        };

        return trim(preg_replace($landlinePattern, '$1 $2 $3 $4', $national) ?? $national);
    }
}
