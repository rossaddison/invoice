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

    public const string NOFOLLOW_SETTING = 'locale_links_nofollow';
    public const string RESTRICT_SETTING = 'restrict_locales';
    public const string ENABLED_SETTING = 'enabled_locales';

    /** The separators the Locale middleware strips to get from 'de-DE' to 'de'. */
    private const array LOCALE_SEPARATORS = ['-', '_'];

    /**
     * @param array<string, string> $supportedLocales config/web/params.php 'locale' => 'locales': the key that
     *                                                appears in the URL => its locale, e.g. 'de' => 'de-DE'
     */
    public function __construct(
        private SettingRepository $settings,
        private array $supportedLocales = [],
    ) {
    }

    /** @return list<string> */
    public function supported(): array
    {
        return array_keys($this->supportedLocales);
    }

    public function isSupported(string $localeKey): bool
    {
        return isset($this->supportedLocales[$localeKey]);
    }

    /**
     * The language key the Locale middleware will select for a path: the same match it makes, so that /de, /de-DE
     * and /de-de are all 'de'. Null when the path has no language segment.
     */
    public function localeKeyInPath(string $path): ?string
    {
        $parts = [];
        foreach ($this->supportedLocales as $code => $locale) {
            $parts[] = $code;
            $parts[] = $locale;
        }
        if ([] === $parts || 1 !== preg_match('#^/(' . implode('|', $parts) . ')\b(/?)#i', $path, $matches)) {
            return null;
        }
        $key = $matches[1];
        if (!isset($this->supportedLocales[$key])) {
            $key = self::withoutRegion($key);
        }
        return isset($this->supportedLocales[$key]) ? $key : null;
    }

    /** Whether the dropdown's language links tell crawlers not to follow them. */
    public function linksNofollow(): bool
    {
        return '1' === $this->settings->getSetting(self::NOFOLLOW_SETTING);
    }

    /** @return list<string> the ticked languages, whatever the switch says */
    public function enabled(): array
    {
        return self::tickedFrom($this->settings->getSetting(self::ENABLED_SETTING));
    }

    /** Whether only the ticked languages are served. */
    public function restricted(): bool
    {
        return self::isRestricted($this->settings->getSetting(self::RESTRICT_SETTING), $this->enabled());
    }

    public function allows(string $localeKey): bool
    {
        return self::permits(
            $this->settings->getSetting(self::RESTRICT_SETTING),
            $this->settings->getSetting(self::ENABLED_SETTING),
            $localeKey,
        );
    }

    /** The same decision from values that are not saved yet, such as the ones a settings form has just posted. */
    public static function permits(string $restrictSetting, string $enabledSetting, string $localeKey): bool
    {
        return !self::isRestricted($restrictSetting, self::tickedFrom($enabledSetting))
            || self::ALWAYS_SERVED === $localeKey
            || in_array($localeKey, self::tickedFrom($enabledSetting), true);
    }

    /**
     * Where to send the administrator after saving the Security tab: back to the same language, unless the
     * posted settings have just switched that language off, which would make the next page a 404.
     *
     * @param array<string, string> $postedSettings
     * @return array<string, string> route arguments for the redirect
     */
    public static function redirectArguments(array $postedSettings, string $currentLocaleKey): array
    {
        return self::permits(
            $postedSettings[self::RESTRICT_SETTING] ?? '',
            $postedSettings[self::ENABLED_SETTING] ?? '',
            $currentLocaleKey,
        ) ? [] : ['_language' => self::ALWAYS_SERVED];
    }

    /** The URL key of a dropdown item's name: 'ptBR' is 'pt-BR'; 'ru' and 'fil' are unchanged. */
    public static function localeKeyOf(string $dropdownItemName): string
    {
        return preg_replace('/^([a-z]{2,3})([A-Z]{2})$/', '$1-$2', $dropdownItemName) ?? $dropdownItemName;
    }

    /**
     * @param list<string> $ticked
     */
    private static function isRestricted(string $restrictSetting, array $ticked): bool
    {
        return '1' === $restrictSetting && [] !== $ticked;
    }

    /** @return list<string> */
    private static function tickedFrom(string $setting): array
    {
        $ticked = [];
        foreach (explode(',', $setting) as $key) {
            $key = trim($key);
            if ('' !== $key) {
                $ticked[] = $key;
            }
        }
        return $ticked;
    }

    private static function withoutRegion(string $locale): string
    {
        foreach (self::LOCALE_SEPARATORS as $separator) {
            $position = strpos($locale, $separator);
            if (false !== $position) {
                return substr($locale, 0, $position);
            }
        }
        return $locale;
    }
}
