<?php

declare(strict_types=1);

namespace App\Auth;

/**
 * The login shown on the Logout button.
 *
 * Logins created by a social sign in carry the provider's numeric id,
 * e.g. facebook64738329name. That id is hidden. A login a person chose,
 * e.g. admin_1, is shown unchanged.
 */
final class DisplayLogin
{
    private const array SOCIAL_PREFIXES = ['facebook', 'github', 'google'];

    public static function of(string $login): string
    {
        foreach (self::SOCIAL_PREFIXES as $prefix) {
            if (str_starts_with($login, $prefix)) {
                return preg_replace('/\d+/', '', $login) ?? $login;
            }
        }
        return $login;
    }
}
