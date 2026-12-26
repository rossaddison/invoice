<?php

declare(strict_types=1);

namespace App\Auth;

/**
 * Whether this install sends email or only saves it to a file. Under
 * YII_ENV=dev every email is written to runtime/mail/*.eml by FileMailer
 * instead of being sent (see config/web/di/mailer.php), unless MAIL_TO_FILE
 * is 0, false, no or off. The mailer configuration and the warning on the
 * sign-up pages both ask here, so they cannot disagree.
 */
final class MailDelivery
{
    private const array SEND_FOR_REAL = ['0', 'false', 'no', 'off'];

    /**
     * @param array<array-key, mixed> $env normally $_ENV
     */
    public static function savesToFile(array $env): bool
    {
        if (($env['YII_ENV'] ?? '') !== 'dev') {
            return false;
        }
        $setting = is_string($env['MAIL_TO_FILE'] ?? null)
            ? strtolower(trim($env['MAIL_TO_FILE']))
            : '';
        return !in_array($setting, self::SEND_FOR_REAL, true);
    }
}
