<?php

namespace App\Support;

/**
 * Builds the "+<country code><national number>" form the registration page uses.
 */
final class PhoneNumber
{
    public const PATTERN = '/^\+\d{7,19}$/';

    public const DEFAULT_COUNTRY_CODE = '+234';

    /**
     * Returns '' when either part is missing so "required" can fail cleanly.
     * A single leading trunk zero on the national part (0801...) is dropped.
     */
    public static function normalize(mixed $countryCode, mixed $nationalNumber): string
    {
        $countryDigits = preg_replace('/\D+/', '', (string) $countryCode);
        $nationalDigits = ltrim(preg_replace('/\D+/', '', (string) $nationalNumber), '0');

        if ($countryDigits === '' || $nationalDigits === '') {
            return '';
        }

        return '+'.$countryDigits.$nationalDigits;
    }
}
