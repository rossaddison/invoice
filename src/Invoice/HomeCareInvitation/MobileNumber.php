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
        if ('' === $trimmed || 1 === preg_match('/[^\d\s().+\-]/', $trimmed)) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        if ('' === $digits) {
            return null;
        }
        if (str_starts_with($trimmed, '+')) {
            // "+44 (0)1632 960123": the (0) is how a national number is written inside an international one
            $international = $digits;
            if (str_starts_with($international, $defaultCountryCode . '0')) {
                $international = $defaultCountryCode . substr($international, strlen($defaultCountryCode) + 1);
            }
        } elseif (str_starts_with($digits, '00')) {
            $international = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $international = $defaultCountryCode . substr($digits, 1);
        } else {
            return null;
        }
        $length = strlen($international);
        if ($length < self::MIN_DIGITS || $length > self::MAX_DIGITS || str_starts_with($international, '0')) {
            return null;
        }
        return '+' . $international;
    }

    /** The number as a person reads it back: "+44 1632 960123" is not needed, so only the last four digits are kept. */
    public static function lastFour(string $international): string
    {
        $digits = preg_replace('/\D+/', '', $international) ?? '';
        return strlen($digits) <= 4 ? $digits : substr($digits, -4);
    }
}
