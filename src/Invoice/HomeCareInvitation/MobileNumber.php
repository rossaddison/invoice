<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareInvitation;

/**
 * Turns the number a worker types at the door into the international form WhatsApp needs ("+441632960123"), or null when
 * it cannot be a phone number. A number with a leading zero is national and gets the default country code (44, the UK);
 * one with a plus sign or a leading 00 is already international.
 */
final class MobileNumber
{
    public const string DEFAULT_COUNTRY_CODE = '44';

    // an international number is at most 15 digits (E.164); under 11 (country code plus a national number) cannot be a full mobile
    private const int MIN_DIGITS = 11;
    private const int MAX_DIGITS = 15;

    public static function toInternational(string $raw, string $defaultCountryCode = self::DEFAULT_COUNTRY_CODE): ?string
    {
        $trimmed = trim($raw);
        $digits = self::digitsOf($trimmed);
        if (null === $digits) {
            return null;
        }
        $international = self::withCountryCode($trimmed, $digits, $defaultCountryCode);
        return null !== $international && self::isPlausibleLength($international) ? '+' . $international : null;
    }

    /** The digits of a number written with spaces, brackets, dots, dashes or a plus; null when anything else is in it. */
    private static function digitsOf(string $trimmed): ?string
    {
        if ('' === $trimmed || 1 === preg_match('/[^\d\s().+\-]/', $trimmed)) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        return '' === $digits ? null : $digits;
    }

    private static function withCountryCode(string $trimmed, string $digits, string $countryCode): ?string
    {
        return match (true) {
            str_starts_with($trimmed, '+') => self::withoutBracketedZero($digits, $countryCode),
            str_starts_with($digits, '00') => substr($digits, 2),
            str_starts_with($digits, '0') => $countryCode . substr($digits, 1),
            default => null,
        };
    }

    /** "+44 (0)1632 960123": the (0) is how a national number is written inside an international one. */
    private static function withoutBracketedZero(string $international, string $countryCode): string
    {
        return str_starts_with($international, $countryCode . '0')
            ? $countryCode . substr($international, strlen($countryCode) + 1)
            : $international;
    }

    private static function isPlausibleLength(string $international): bool
    {
        $length = strlen($international);
        return $length >= self::MIN_DIGITS && $length <= self::MAX_DIGITS && !str_starts_with($international, '0');
    }
    /** The number as a person reads it back: "+44 1632 960123" is not needed, so only the last four digits are kept. */
    public static function lastFour(string $international): string
    {
        $digits = preg_replace('/\D+/', '', $international) ?? '';
        return strlen($digits) <= 4 ? $digits : substr($digits, -4);
    }
}
