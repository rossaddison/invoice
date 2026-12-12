<?php

declare(strict_types=1);

namespace App\Invoice\Setting;

/**
 * What the Settings > Security tab decides about the language (locale) part of public URLs such as /ru/inv/guest.
 *
 * A crawler that follows the language dropdown reaches every page once per language, so two switches limit it:
 * the dropdown links can carry rel="nofollow", and only the languages ticked on the tab can be served. Both are off
 * until chosen. English is always served, and a restriction with nothing ticked serves every language, so the
 * switch can never lock the site out of all of them.
 */
final readonly class LocalePolicy
{
    /** The language that is served whatever is ticked. */
    public const string ALWAYS_SERVED = 'en';

    /**
     * @param list<string> $supportedLocaleKeys the keys of config/web/params.php 'locale' => 'locales', as they
     *                                          appear in the URL: 'ru', 'pt-BR', 'zh-CN'
     */
    public function __construct(
        private SettingRepository $settings,
        private array $supportedLocaleKeys = [],
    ) {
    }

    /** @return list<string> */
    public function supported(): array
    {
        return $this->supportedLocaleKeys;
    }

    public function isSupported(string $localeKey): bool
    {
        return in_array($localeKey, $this->supportedLocaleKeys, true);
    }

    /** Whether the dropdown's language links tell crawlers not to follow them. */
    public function linksNofollow(): bool
    {
        return '1' === $this->settings->getSetting('locale_links_nofollow');
    }

    /** @return list<string> the ticked languages, whatever the switch says */
    public function enabled(): array
    {
        $ticked = [];
        foreach (explode(',', $this->settings->getSetting('enabled_locales')) as $key) {
            $key = trim($key);
            if ('' !== $key) {
                $ticked[] = $key;
            }
        }
        return $ticked;
    }

    /** Whether only the ticked languages are served. */
    public function restricted(): bool
    {
        return '1' === $this->settings->getSetting('restrict_locales') && [] !== $this->enabled();
    }

    public function allows(string $localeKey): bool
    {
        return !$this->restricted()
            || self::ALWAYS_SERVED === $localeKey
            || in_array($localeKey, $this->enabled(), true);
    }

    /** The URL key of a dropdown item's name: 'ptBR' is 'pt-BR'; 'ru' and 'fil' are unchanged. */
    public static function localeKeyOf(string $dropdownItemName): string
    {
        return preg_replace('/^([a-z]{2,3})([A-Z]{2})$/', '$1-$2', $dropdownItemName) ?? $dropdownItemName;
    }
}
