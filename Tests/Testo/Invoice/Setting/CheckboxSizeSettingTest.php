<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Setting;

use App\Invoice\BaseController;
use App\Invoice\InvoiceController;
use App\Invoice\Setting\CheckboxSize;
use App\Invoice\Setting\SettingController;
use App\Invoice\Setting\SettingRepository;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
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
    private const string KEY = CheckboxSize::SETTING_KEY;

    private const string FORM_KEY = 'settings[' . CheckboxSize::SETTING_KEY . ']';

    /**
     * The settings form's body, read through the controller that uses the
     * trait (built without its dependencies: only the repository is needed).
     *
     * @return array<string, string>
     */
    private function body(string $saved): array
    {
        $settings = TypedMock::of(SettingRepository::class);
        $settings->shouldReceive('getSetting')->andReturnUsing(
            static fn (string $key): string => self::KEY === $key ? $saved : '',
        );
        $controller = new ReflectionClass(SettingController::class)
            ->newInstanceWithoutConstructor();
        new ReflectionProperty(BaseController::class, 'sR')
            ->setValue($controller, $settings);
        /** @var array<string, string> $body */
        $body = new ReflectionMethod($controller, 'buildBootstrap5Body')
            ->invoke($controller);

        return $body;
    }

    public function aSettingNeverSavedShowsTheDefaultOfTwenty(): void
    {
        Assert::same($this->body('')[self::FORM_KEY], '20');
    }

    public function aSavedSizeIsShownAsItIs(): void
    {
        Assert::same($this->body('28')[self::FORM_KEY], '28');
    }

    public function aSavedSizeOutsideTheRangeIsShownClamped(): void
    {
        Assert::same($this->body('0')[self::FORM_KEY], '16');
        Assert::same($this->body('900')[self::FORM_KEY], '40');
    }

    public function aFreshInstallSeedsTwenty(): void
    {
        $controller = new ReflectionClass(InvoiceController::class)
            ->newInstanceWithoutConstructor();
        $method = new ReflectionMethod($controller, 'firstRunDefaultsPartOne');
        /** @var array<string, bool|int|string> $defaults */
        $defaults = $method->invoke($controller);

        Assert::same($defaults[self::KEY], '20');
    }
}
