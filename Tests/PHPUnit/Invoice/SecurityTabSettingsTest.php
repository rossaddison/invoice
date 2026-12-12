<?php

declare(strict_types=1);

namespace Tests\PHPUnit\Invoice;

use App\Invoice\Setting\Trait\SettingTooltipTrait;
use App\Invoice\Trait\InvoiceInstallTrait;
use PHPUnit\Framework\TestCase;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The Settings > Security tab's three settings are registered like any other: a tooltip with both texts, and a
 * first-run default that leaves everything off.
 */
final class SecurityTabSettingsTest extends TestCase
{
    private const array SETTINGS = ['locale_links_nofollow', 'restrict_locales', 'enabled_locales'];

    public function testEachSettingHasATooltipWithAWhyAndAWhere(): void
    {
        $tooltips = new class {
            use SettingTooltipTrait;
        };
        /** @var array<string, array{why: string, where: string}> $table */
        $table = $tooltips->tooltipArray();

        foreach (self::SETTINGS as $key) {
            $this->assertArrayHasKey($key, $table);
            $this->assertNotSame('', $table[$key]['why'], $key);
            $this->assertNotSame('', $table[$key]['where'], $key);
        }
    }

    public function testEachSettingStartsOff(): void
    {
        $install = new class ($this->createStub(TranslatorInterface::class)) {
            use InvoiceInstallTrait;

            public function __construct(private readonly TranslatorInterface $translator)
            {
            }

            public function flashMessage(string $level, string $message): void
            {
            }

            /** @return array<string, mixed> */
            public function defaults(): array
            {
                return $this->firstRunDefaultsPartTwo();
            }
        };
        $defaults = $install->defaults();

        $this->assertSame(0, $defaults['locale_links_nofollow']);
        $this->assertSame(0, $defaults['restrict_locales']);
        $this->assertSame('', $defaults['enabled_locales']);
    }
}
