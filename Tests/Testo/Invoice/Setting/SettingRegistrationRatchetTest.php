<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Setting;

use App\Invoice\Setting\SettingRepository;
use ReflectionClass;
use Testo\Assert;
use Testo\Test;

/**
 * A setting is registered in three places: a field on a settings tab, a default in the first-run settings that
 * InvoiceController installs (InvoiceInstallTrait), and a tooltip entry (SettingTooltipTrait). Most of the settings
 * that already existed lack one or both, and show_tax_point_note was first added with only the field.
 *
 * This is a ratchet. The settings that lack a default or a tooltip today are frozen in two text files, and the tests
 * fail when
 *  - a setting NOT in a file is on a tab without a default / a tooltip (a new setting has been added unregistered);
 *  - a setting IS in a file but has since been given one (delete it from the file so the list only ever shrinks).
 *
 * The first-run installer wipes every setting as part of installing, so its defaults are read as source, never run.
 */
#[Test]
final class SettingRegistrationRatchetTest
{
    private const string WITHOUT_DEFAULT = __DIR__ . '/Fixtures/settings-without-default.txt';
    private const string WITHOUT_TOOLTIP = __DIR__ . '/Fixtures/settings-without-tooltip.txt';

    private function root(): string
    {
        return dirname(__DIR__, 4);
    }

    /** @return list<string> every setting key that has a field on a settings tab */
    private function tabKeys(): array
    {
        $keys = [];
        $files = glob($this->root() . '/resources/views/invoice/setting/views/*.php');
        foreach ($files === false ? [] : $files as $file) {
            $source = (string) file_get_contents($file);
            preg_match_all('/settings\[([a-z0-9_]+)\]/', $source, $matches);
            foreach ($matches[1] as $key) {
                $keys[$key] = true;
            }
            // a field named with a class constant: 'settings[' . ServiceType::SETTING_KEY . '][]'
            preg_match_all('/settings\[\' \. ([A-Za-z]+)::([A-Z0-9_]+)/', $source, $named, PREG_SET_ORDER);
            foreach ($named as $match) {
                $key = $this->constantValue($match[1], $match[2]);
                if ($key !== null) {
                    $keys[$key] = true;
                }
            }
        }
        return array_map('strval', array_keys($keys));
    }

    /** The value of a string class constant that a settings view names by its short class name, or null. */
    private function constantValue(string $shortClass, string $constant): ?string
    {
        foreach (['App\\Invoice\\', 'App\\Invoice\\Enum\\', 'App\\Invoice\\Setting\\'] as $namespace) {
            $name = $namespace . $shortClass . '::' . $constant;
            if (defined($name)) {
                // the constants a settings view names are all strings (SETTING_KEY and friends)
                /** @var string|null $value */
                $value = constant($name);
                return is_string($value) ? $value : null;
            }
        }
        return null;
    }

    /** @return array<string, true> the keys in the first-run defaults */
    private function defaults(): array
    {
        $source = (string) file_get_contents($this->root() . '/src/Invoice/Trait/InvoiceInstallTrait.php');
        // The defaults are split over several methods (SonarCloud's 150-line limit), each `firstRunDefaults...()`
        // returning one array literal.
        Assert::true(preg_match_all(
            '/private function firstRunDefaults\w+\(\): array\n    \{\n        return \[(.*?)\n        \];/s',
            $source,
            $blocks,
        ) > 0);
        $keys = [];
        foreach ($blocks[1] as $block) {
            preg_match_all("/^\\s*'([a-z0-9_]+)'\\s*=>/m", $block, $matches);
            foreach ($matches[1] as $key) {
                $keys[$key] = true;
            }
        }
        // Kept out of the array literals on purpose (SonarCloud's duplicate-code check), assigned one by one.
        preg_match_all('/\$default_settings\[\'([a-z0-9_]+)\'\]\s*=/', $source, $assigned);
        foreach ($assigned[1] as $key) {
            $keys[$key] = true;
        }
        return $keys;
    }

    /** @return array<string, true> */
    private function tooltips(): array
    {
        $repository = (new ReflectionClass(SettingRepository::class))->newInstanceWithoutConstructor();
        return array_fill_keys(array_map('strval', array_keys($repository->tooltipArray())), true);
    }

    /** @return list<string> */
    private function baseline(string $file): array
    {
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        return $lines === false ? [] : $lines;
    }

    /**
     * @param array<string, true> $registered
     * @return list<string> keys on a tab that are not registered
     */
    private function unregistered(array $registered): array
    {
        return array_values(array_filter($this->tabKeys(), static fn (string $key): bool => !isset($registered[$key])));
    }

    public function aSettingAddedToATabHasADefaultInTheFirstRunSettings(): void
    {
        $new = array_values(array_diff($this->unregistered($this->defaults()), $this->baseline(self::WITHOUT_DEFAULT)));

        Assert::same($new, [], 'Add these to the defaults in InvoiceInstallTrait (installDefaultSettingsOnFirstRun)');
    }

    public function aSettingAddedToATabHasATooltipEntry(): void
    {
        $new = array_values(array_diff($this->unregistered($this->tooltips()), $this->baseline(self::WITHOUT_TOOLTIP)));

        Assert::same($new, [], 'Add these to the tooltip entries in SettingTooltipTrait');
    }

    public function theDefaultBaselineHoldsOnlySettingsThatStillLackADefault(): void
    {
        $stale = array_values(array_diff($this->baseline(self::WITHOUT_DEFAULT), $this->unregistered($this->defaults())));

        Assert::same($stale, [], 'These now have a default: delete them from settings-without-default.txt');
    }

    public function theTooltipBaselineHoldsOnlySettingsThatStillLackATooltip(): void
    {
        $stale = array_values(array_diff($this->baseline(self::WITHOUT_TOOLTIP), $this->unregistered($this->tooltips())));

        Assert::same($stale, [], 'These now have a tooltip: delete them from settings-without-tooltip.txt');
    }

    public function theTabScanFindsTheSettingsItIsMeantToGuard(): void
    {
        Assert::true(count($this->tabKeys()) > 150);
        Assert::true(in_array('show_tax_point_note', $this->tabKeys(), true));
        Assert::true(isset($this->defaults()['enable_vat_registration']));
        Assert::true(isset($this->tooltips()['enable_vat_registration']));
    }
}
