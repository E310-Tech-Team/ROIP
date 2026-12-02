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
     * Longest national number (after the trunk zero) we expect. A longer value
     * that starts with the country code means the user typed the full
     * international number into the national box.
     */
    private const MAX_NATIONAL_DIGITS = 10;

    /**
     * Returns '' when either part is missing so "required" can fail cleanly.
     * Leading trunk zeros on the national part (0801...) are dropped.
     * A national part typed in full international form (+234 801..., 234801...,
     * 00234801..., +234 0801...) is not given the country code twice. A "+"
     * number for a different country is taken as complete and the country code
     * box is ignored.
     */
    public static function normalize(mixed $countryCode, mixed $nationalNumber): string
    {
        if (! is_scalar($countryCode) || ! is_scalar($nationalNumber)) {
            return '';
        }

        $national = trim((string) $nationalNumber);
        $nationalDigits = self::digits($national);
        $countryDigits = self::digits((string) $countryCode);

        $isOtherCountry = $countryDigits === '' || ! str_starts_with($nationalDigits, $countryDigits);
        if (str_starts_with($national, '+') && $isOtherCountry) {
            return $nationalDigits === '' ? '' : '+'.$nationalDigits;
        }

        $nationalDigits = self::withoutCountryPrefix(ltrim($nationalDigits, '0'), $countryDigits, str_starts_with($national, '+'));

        if ($countryDigits === '' || $nationalDigits === '') {
            return '';
        }

        return '+'.$countryDigits.$nationalDigits;
    }

    private static function withoutCountryPrefix(string $nationalDigits, string $countryDigits, bool $hasPlus): string
    {
        $isInternational = $countryDigits !== ''
            && ($hasPlus || strlen($nationalDigits) > self::MAX_NATIONAL_DIGITS)
            && str_starts_with($nationalDigits, $countryDigits);

        return $isInternational
            ? ltrim(substr($nationalDigits, strlen($countryDigits)), '0')
            : $nationalDigits;
    }

    private static function digits(string $value): string
    {
        return (string) preg_replace('/\D+/', '', $value);
    }
}
