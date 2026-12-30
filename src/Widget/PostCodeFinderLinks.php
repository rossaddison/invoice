<?php

declare(strict_types=1);

namespace App\Widget;

use App\Invoice\Setting\SettingRepository;
use Yiisoft\Html\Html;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The Post Code Finder link for a Post Code field, drawn above its input, and
 * beside it a link to the Settings input where that address is changed
 * (setting/tabIndex#post_code_setting, the Location tab).
 *
 * The address is the post_code_finder_url setting. While it is empty the
 * default below is used, so installs from before the setting existed work
 * without a database step. Only an http or https address is linked.
 */
final readonly class PostCodeFinderLinks
{
    public const string SETTING_KEY = 'post_code_finder_url';

    public const string DEFAULT_URL
        = 'https://www.royalmail.com/find-a-postcode';

    /** The id of the Settings input: the hash the settings link goes to. */
    public const string INPUT_ID = 'post_code_setting';
    public const string THEME = 'bootstrap5-vertical';

    private const string SETTINGS_TAB = 'location';

    private const string SETTINGS_ICON = '⚙️';

    public function __construct(
        private SettingRepository $settings,
        private UrlGeneratorInterface $urlGenerator,
        private TranslatorInterface $translator,
    ) {
    }

    /** The saved address, or the default while none is saved. */
    public static function configuredUrl(SettingRepository $settings): string
    {
        $url = trim($settings->getSetting(self::SETTING_KEY));

        return '' === $url ? self::DEFAULT_URL : $url;
    }

    /** The address to link to, or '' when it is not an http(s) address. */
    public function finderUrl(): string
    {
        $url = self::configuredUrl($this->settings);
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $web = in_array($scheme, ['http', 'https'], true);

        return $web && false !== filter_var($url, FILTER_VALIDATE_URL)
            ? $url
            : '';
    }

    /** The Settings page, on the Location tab, at the address input. */
    public function settingsUrl(): string
    {
        return $this->urlGenerator->generate(
            'setting/tabIndex',
            [],
            ['active' => self::SETTINGS_TAB],
            self::INPUT_ID,
        );
    }

    /**
     * The two links as HTML, for above the Post Code input: the finder (the
     * words Post Code Finder, in a new tab) and the settings link beside it.
     * Without a usable address the words are plain text.
     */
    public function links(): string
    {
        $name = $this->translator->translate('post.code.finder');
        $finder = $this->finderUrl();
        $link = Html::encode($name);
        if ('' !== $finder) {
            $link = Html::a($name, $finder)
                ->addAttributes(['target' => '_blank'])
                ->addAttributes(['rel' => 'noopener noreferrer'])
                ->render();
        }
        $change = $this->translator->translate('post.code.finder.change');
        $settings = Html::a(self::SETTINGS_ICON, $this->settingsUrl())
            ->addAttributes(['title' => $change, 'aria-label' => $change])
            ->render();

        return Html::div($link . ' ' . $settings, ['class' => 'mb-1'])
            ->encode(false)
            ->render();
    }
}
