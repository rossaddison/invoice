<?php

declare(strict_types=1);

namespace App\Widget;

use App\Invoice\Setting\SettingRepository;
use Yiisoft\Html\Html;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The label of a Post Code field with the Post Code Finder link on it, and
 * beside it a link to the Settings input where that address is changed
 * (setting/tabIndex#post_code_setting, the Location tab).
 *
 * The address is the post_code_finder_url setting. While it is empty the
 * default below is used, so installs from before the setting existed work
 * without a database step. Only an http or https address is linked.
 */
final readonly class PostCodeFinderLabel
{
    public const string SETTING_KEY = 'post_code_finder_url';

    public const string DEFAULT_URL
        = 'https://www.royalmail.com/find-a-postcode';

    /** The id of the Settings input: the hash the settings link goes to. */
    public const string INPUT_ID = 'post_code_setting';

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
     * The label as HTML: the text linked to the finder, then the settings
     * link. Use it with the label's encoding switched off.
     */
    public function label(string $text): string
    {
        $name = $this->translator->translate('post.code.finder');
        $finder = $this->finderUrl();
        $label = Html::encode($text);
        if ('' !== $finder) {
            $label = Html::a($text, $finder)
                ->addAttributes(['target' => '_blank', 'title' => $name])
                ->addAttributes(['rel' => 'noopener noreferrer'])
                ->render();
        }
        $change = $this->translator->translate('post.code.finder.change');
        $settings = Html::a(self::SETTINGS_ICON, $this->settingsUrl())
            ->addAttributes(['title' => $change, 'aria-label' => $change])
            ->render();

        return $label . ' ' . $settings;
    }
}
