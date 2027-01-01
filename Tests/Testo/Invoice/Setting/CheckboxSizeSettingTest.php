<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Setting;

use App\Invoice\Setting\SettingRepository;
use App\Invoice\Setting\Trait\SettingsTabBootstrap5;
use App\Invoice\Trait\InvoiceInstallTrait;
use ReflectionMethod;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;

/**
 * bootstrap5_checkbox_size: the settings form shows the saved size (20 when
 * never saved) and a fresh install seeds 20.
 */
#[Test]
final class CheckboxSizeSettingTest
{
    private const string KEY = 'bootstrap5_checkbox_size';

    private const string FORM_KEY = 'settings[bootstrap5_checkbox_size]';

    /**
     * @return array<string, string> the settings form's body
     */
    private function body(string $saved): array
    {
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')->andReturnUsing(
            static fn (string $key): string => self::KEY === $key ? $saved : '',
        );
        $form = new class ($settings) {
            use SettingsTabBootstrap5;

            public function __construct(private SettingRepository $sR)
            {
            }

            /** @return array<string, string> */
            public function body(): array
            {
                return $this->buildBootstrap5Body();
            }
        };

        return $form->body();
    }

    public function aSettingNeverSavedShowsTheDefaultOfTwenty(): void
    {
        Assert::same($this->body('')[self::FORM_KEY], '20');
    }

    public function aSavedSizeIsShownAsItIs(): void
    {
        Assert::same($this->body('28')[self::FORM_KEY], '28');
    }

    public function aSavedZeroIsShownNotReplacedByTheDefault(): void
    {
        Assert::same($this->body('0')[self::FORM_KEY], '0');
    }

    public function aFreshInstallSeedsTwenty(): void
    {
        $installer = new class {
            use InvoiceInstallTrait;
        };
        $method = new ReflectionMethod($installer, 'firstRunDefaultsPartOne');
        /** @var array<string, mixed> $defaults */
        $defaults = $method->invoke($installer);

        Assert::same($defaults[self::KEY], '20');
    }
}
