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
        return new LocalePolicy($settings, ['en', 'ru', 'pt-BR']);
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

    public function itKnowsWhichKeysAreLanguagesAndMapsDropdownNamesToThem(): void
    {
        $policy = $this->policy([]);

        Assert::same($policy->supported(), ['en', 'ru', 'pt-BR']);
        Assert::true($policy->isSupported('pt-BR'));
        Assert::false($policy->isSupported('login'));
        Assert::same(LocalePolicy::localeKeyOf('ptBR'), 'pt-BR');
        Assert::same(LocalePolicy::localeKeyOf('zhCN'), 'zh-CN');
        Assert::same(LocalePolicy::localeKeyOf('ru'), 'ru');
        Assert::same(LocalePolicy::localeKeyOf('fil'), 'fil');
    }
}
