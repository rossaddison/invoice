<?php

declare(strict_types=1);

namespace App\Invoice\WindowCleaning;

/**
 * The contact details on the front page: the company's email address, which
 * the Front Page settings tab can show (it is hidden unless the setting is
 * saved as 0), and its web address, which is shown as a link a visitor can
 * follow.
 */
final class FrontPageContact
{
    /** Saved as 0 to show the email address; hidden unless it is saved as 0. */
    public const string HIDE_EMAIL_KEY = 'no_front_page_email';

    /** The id of the company form's Email input, the anchor the setting links to. */
    public const string COMPANY_EMAIL_ID = 'company_email';

    /** The id of the Hide email checkbox on the Front Page settings tab. */
    public const string HIDE_EMAIL_ID = 'no_front_page_email';

    /** Whether the saved value keeps the email address off the front page. */
    public static function emailHidden(string $saved): bool
    {
        return '0' !== $saved;
    }

    /** The email for the front page: empty unless the saved value shows it. */
    public static function visibleEmail(string $saved, ?string $email): string
    {
        return self::emailHidden($saved) ? '' : ($email ?? '');
    }

    /**
     * The address to open for the company's web address: http and https only,
     * and a bare address such as example.test gets https:// in front. Empty
     * when it cannot be a link.
     */
    public static function webUrl(string $web): string
    {
        $web = trim($web);
        if ('' === $web) {
            return '';
        }
        if (1 !== preg_match('#^[a-z][a-z0-9+.-]*:#i', $web)) {
            $web = 'https://' . $web;
        }
        $scheme = strtolower((string) parse_url($web, PHP_URL_SCHEME));
        $valid = false !== filter_var($web, FILTER_VALIDATE_URL);

        return $valid && in_array($scheme, ['http', 'https'], true) ? $web : '';
    }

    /** The mailto: link for the email address; empty when it is not an email. */
    public static function mailtoUrl(string $email): string
    {
        $email = trim($email);
        $valid = false !== filter_var($email, FILTER_VALIDATE_EMAIL);

        return $valid ? 'mailto:' . $email : '';
    }
}
