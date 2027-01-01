<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Setting;

use App\Invoice\Setting\CheckboxSize;
use Testo\Assert;
use Testo\Test;

/**
 * The checkbox size setting: the value to use, and the CSS the storefront
 * writes into its page because it does not load overrides.css.
 */
#[Test]
final class CheckboxSizeTest
{
    public function aSettingNeverSavedTakesTheDefault(): void
    {
        Assert::same(CheckboxSize::fromSetting(''), 20);
    }

    public function aSavedSizeIsUsedAsItIs(): void
    {
        Assert::same(CheckboxSize::fromSetting('28'), 28);
        Assert::same(CheckboxSize::fromSetting('16'), 16);
        Assert::same(CheckboxSize::fromSetting('40'), 40);
    }

    public function aSizeOutsideTheRangeIsClamped(): void
    {
        Assert::same(CheckboxSize::fromSetting('2'), 16);
        Assert::same(CheckboxSize::fromSetting('900'), 40);
        Assert::same(CheckboxSize::fromSetting('-5'), 16);
    }

    public function aStoredZeroIsAValueNotAMissingSetting(): void
    {
        Assert::same(CheckboxSize::fromSetting('0'), 16);
    }

    public function theCssSetsTheVariableAndCarriesTheRules(): void
    {
        $css = CheckboxSize::css(32);

        Assert::true(str_starts_with($css, ':root { --checkbox-size: 32px; } '));
        Assert::true(str_ends_with($css, CheckboxSize::RULES));
    }

    public function theStorefrontRulesAreTheSameAsTheOnesInOverridesCss(): void
    {
        $file = dirname(__DIR__, 4) . '/src/Invoice/Asset/invoice/css/overrides.css';
        $css = (string) file_get_contents($file);
        $withoutComments = (string) preg_replace('~/\*.*?\*/~s', '', $css);
        $collapsed = (string) preg_replace('/\s+/', ' ', $withoutComments);

        Assert::true(str_contains($collapsed, CheckboxSize::RULES));
    }
}
