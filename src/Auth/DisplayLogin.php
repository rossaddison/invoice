<?php

declare(strict_types=1);

namespace App\Auth;

use Yiisoft\Html\Tag\I;
use Yiisoft\Html\Tag\Img;

/**
 * How a login is shown on the Logout button.
 *
 * A social sign in creates a login that identifies the account and holds
 * the provider's account id, e.g. facebook64738329name. That login is stored
 * unchanged but never shown: the provider's icon, the one on the login page
 * button, is shown instead. A login a person chose, e.g. admin_1 or
 * github_admin_1, is shown as is.
 *
 * The patterns follow how src/Auth/Trait/Callback.php builds each login. A
 * chosen login cannot contain a space (SignupForm::LOGIN_PATTERN), which is
 * what identifies a VKontakte login.
 */
final class DisplayLogin
{
    private const string GOVUK_IMAGE = '/img/govuk-opengraph-image.png';

    /** @var array<string, string> login pattern => Bootstrap Icons classes */
    private const array ICON_CLASSES = [
        '/^facebook\d/' => 'bi bi-facebook',
        '/^github\d/' => 'bi bi-github',
        '/^google\d/' => 'bi bi-google',
        '/^twitter\d/' => 'bi bi-twitter',
        '/^linkedIn/' => 'bi bi-linkedin',
        '/^ms\d{4}$/' => 'bi bi-microsoft',
    ];

    /** @var array<string, string> login pattern => image */
    private const array IMAGES = [
        '/^govuk\d/' => self::GOVUK_IMAGE,
        '/^hmrc\d/' => self::GOVUK_IMAGE,
        '/^yx.*\d{4}$/' => '/img/yandex-24.jpg',
        '/\s.*\d{4}$/u' => '/img/vkontakte-24.jpg',
    ];

    /**
     * The provider's icon as HTML, or null when the person chose the login.
     */
    public static function providerIcon(string $login): ?string
    {
        foreach (self::ICON_CLASSES as $pattern => $iconClass) {
            if (preg_match($pattern, $login) === 1) {
                return new I()->addClass($iconClass)->render();
            }
        }
        foreach (self::IMAGES as $pattern => $src) {
            if (preg_match($pattern, $login) === 1) {
                return new Img()->src($src)->height(20)->render();
            }
        }
        return null;
    }
}
