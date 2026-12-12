<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Setting;

use App\Invoice\Setting\LocalePolicy;
use App\Invoice\Setting\SettingRepository;
use Mockery as m;
use Testo\Assert;
use Testo\Test;

/**
 * Settings > Security: the two switches and the ticked languages. Both switches are off until chosen, English is
 * always served, and a restriction with nothing ticked serves everything.
 */
#[Test]
final class LocalePolicyTest
{
    /** @param array<string, string> $values */
    private function policy(array $values): LocalePolicy
    {
        /** @var SettingRepository&m\MockInterface $settings */
        $settings = m::mock(SettingRepository::class);
        $settings->shouldReceive('getSetting')->andReturnUsing(static fn (string $key): string => $values[$key] ?? '');
        return new LocalePolicy($settings, ['en' => 'en-US', 'ru' => 'ru-RU', 'pt-BR' => 'pt-BR', 'de' => 'de-DE']);
    }

    public function nothingIsRestrictedUntilChosen(): void
    {
        $policy = $this->policy([]);

        Assert::false($policy->linksNofollow());
        Assert::false($policy->restricted());
        Assert::true($policy->allows('ru'));
    }

    public function theNofollowSwitchIsOnlyOnForOne(): void
    {
        Assert::true($this->policy(['locale_links_nofollow' => '1'])->linksNofollow());
        Assert::false($this->policy(['locale_links_nofollow' => '0'])->linksNofollow());
    }

    public function aRestrictionServesTheTickedLanguagesAndEnglish(): void
    {
        $policy = $this->policy(['restrict_locales' => '1', 'enabled_locales' => 'ru, pt-BR,']);

        Assert::true($policy->restricted());
        Assert::same($policy->enabled(), ['ru', 'pt-BR']);
        Assert::true($policy->allows('ru'));
        Assert::true($policy->allows('pt-BR'));
        Assert::true($policy->allows('en'));
        Assert::false($policy->allows('de'));
    }

    public function aRestrictionWithNothingTickedServesEverything(): void
    {
        $policy = $this->policy(['restrict_locales' => '1', 'enabled_locales' => ' , ']);

        Assert::false($policy->restricted());
        Assert::true($policy->allows('de'));
    }

    public function tickedLanguagesAreIgnoredWhileTheSwitchIsOff(): void
    {
        $policy = $this->policy(['restrict_locales' => '0', 'enabled_locales' => 'ru']);

        Assert::false($policy->restricted());
        Assert::true($policy->allows('de'));
    }

    public function aPathIsResolvedToALanguageTheWayTheLocaleMiddlewareDoes(): void
    {
        $policy = $this->policy([]);

        Assert::same($policy->localeKeyInPath('/de/inv/guest'), 'de');
        // the locale form and any case are the same language: Locale matches them and strips the region
        Assert::same($policy->localeKeyInPath('/de-DE/inv/guest'), 'de');
        Assert::same($policy->localeKeyInPath('/de-de/login'), 'de');
        Assert::same($policy->localeKeyInPath('/DE'), null);
        Assert::same($policy->localeKeyInPath('/pt-BR/x'), 'pt-BR');
        Assert::same($policy->localeKeyInPath('/ru'), 'ru');
        Assert::same($policy->localeKeyInPath('/login'), null);
        Assert::same($policy->localeKeyInPath('/'), null);
        // not a word boundary: /deutsch is not /de
        Assert::same($policy->localeKeyInPath('/deutsch'), null);
    }

    public function aPolicyWithNoLanguagesResolvesNothing(): void
    {
        /** @var SettingRepository&m\MockInterface $settings */
        $settings = m::mock(SettingRepository::class);

        Assert::same((new LocalePolicy($settings))->localeKeyInPath('/de/login'), null);
    }

    public function postedValuesDecideTheRedirectAfterSavingTheTab(): void
    {
        // the language in use has just been switched off: go to English instead of a 404
        Assert::same(
            LocalePolicy::redirectArguments(['restrict_locales' => '1', 'enabled_locales' => 'ru'], 'de'),
            ['_language' => 'en'],
        );
        // still allowed, or the restriction is off, or the tab was not posted: stay where you are
        Assert::same(LocalePolicy::redirectArguments(['restrict_locales' => '1', 'enabled_locales' => 'ru,de'], 'de'), []);
        Assert::same(LocalePolicy::redirectArguments(['restrict_locales' => '0', 'enabled_locales' => 'ru'], 'de'), []);
        Assert::same(LocalePolicy::redirectArguments(['restrict_locales' => '1', 'enabled_locales' => ''], 'de'), []);
        Assert::same(LocalePolicy::redirectArguments([], 'de'), []);
        Assert::same(LocalePolicy::redirectArguments(['restrict_locales' => '1', 'enabled_locales' => 'ru'], 'en'), []);
    }

    public function itKnowsWhichKeysAreLanguagesAndMapsDropdownNamesToThem(): void
    {
        $policy = $this->policy([]);

        Assert::same($policy->supported(), ['en', 'ru', 'pt-BR', 'de']);
        Assert::true($policy->isSupported('pt-BR'));
        Assert::false($policy->isSupported('login'));
        Assert::same(LocalePolicy::localeKeyOf('ptBR'), 'pt-BR');
        Assert::same(LocalePolicy::localeKeyOf('zhCN'), 'zh-CN');
        Assert::same(LocalePolicy::localeKeyOf('ru'), 'ru');
        Assert::same(LocalePolicy::localeKeyOf('fil'), 'fil');
    }
}
