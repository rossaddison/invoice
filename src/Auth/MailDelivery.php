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
        return !in_array(
            strtolower(trim(self::text($env, 'MAIL_TO_FILE'))),
            self::SEND_FOR_REAL,
            true,
        );
    }

    /**
     * @param array<array-key, mixed> $env
     */
    private static function text(array $env, string $key): string
    {
        return is_string($env[$key] ?? null) ? $env[$key] : '';
    }
}
