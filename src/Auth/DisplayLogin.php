<?php

declare(strict_types=1);

namespace App\Auth;

/**
 * How a login is shown on the Logout button.
 *
 * A social sign in creates a login made of the provider name and the
 * provider's numeric account id, e.g. facebook64738329name. That login
 * identifies the account, so it is stored unchanged, but it is never shown:
 * the provider's icon, the one on the login page buttons, is shown instead.
 * A login a person chose, e.g. admin_1 or github_admin_1, is shown as is.
 */
final class DisplayLogin
{
    private const array PROVIDER_ICONS = [
        'facebook' => 'bi bi-facebook',
        'github' => 'bi bi-github',
        'google' => 'bi bi-google',
    ];

    /**
     * The Bootstrap Icons classes of the provider that created this login,
     * or null when the login was chosen by the person.
     */
    public static function providerIconClass(string $login): ?string
    {
        foreach (self::PROVIDER_ICONS as $provider => $iconClass) {
            if (preg_match('/^' . $provider . '\d/', $login) === 1) {
                return $iconClass;
            }
        }
        return null;
    }
}
