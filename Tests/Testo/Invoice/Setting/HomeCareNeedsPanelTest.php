<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Setting;

use Testo\Assert;
use Testo\Test;

/**
 * The HomeCare settings tab opens with a plain-words panel, "What Home Care needs", that is always visible (the info
 * icons only show in debug mode). Its badges are read from the settings: the Home Care switch, whether the public
 * sign-up is open, and whether a Turnstile Secret Key and a default invoice group are set. The tab is rendered with
 * stand-ins for the settings and the translator; the real English messages are used.
 */
#[Test]
final class HomeCareNeedsPanelTest
{
    /** @param array<string, string> $settings */
    private function render(array $settings): string
    {
        /** @var array<string, string> $messages */
        $messages = require dirname(__DIR__, 4) . '/resources/messages/en/app.php';
        $s = new class ($settings) {
            /** @param array<string, string> $values */
            public function __construct(private readonly array $values)
            {
            }

            public function getSetting(string $key): string
            {
                return $this->values[$key] ?? '';
            }

            public function infoIcon(string $key): string
            {
                return '';
            }
        };
        $translator = new class ($messages) {
            /** @param array<string, string> $messages */
            public function __construct(private readonly array $messages)
            {
            }

            public function translate(string $id): string
            {
                return $this->messages[$id] ?? '[' . $id . ']';
            }
        };
        $urlGenerator = new class {
            public function generate(string $name): string
            {
                return '/invoice/' . $name;
            }
        };

        return $this->renderHomeCareTab([
            's' => $s,
            'translator' => $translator,
            'urlGenerator' => $urlGenerator,
            'hidden_inv_columns' => [],
            'hidden_inv_guest_columns' => [],
            'category_secondaries' => [],
            'workers' => [],
            'body' => [],
        ]);
    }

    /**
     * Takes the variables as a plain array, so the view is analysed against what the renderer would give it and not
     * against locals built here (the same shape as BusinessTypeSettingTest::renderGeneralTab()).
     *
     * @param array<string, mixed> $variables
     */
    private function renderHomeCareTab(array $variables): string
    {
        ob_start();
        (static function () use ($variables): void {
            extract($variables);
            require dirname(__DIR__, 4) . '/resources/views/invoice/setting/views/partial_settings_homecare.php';
        })();

        return (string) ob_get_clean();
    }

    public function theTabOpensWithThePanel(): void
    {
        $html = $this->render([]);

        Assert::true(str_contains($html, 'id="homecare-needs"'));
        Assert::true(str_contains($html, 'What Home Care needs'));
        // it names both settings the way the settings forms label them
        Assert::true(str_contains($html, 'Enable Home Care QR Auto-Invoice'));
        Assert::true(str_contains($html, 'No home care signup needed'));
        // and says they are separate
        Assert::true(str_contains($html, 'does not switch Home Care on or off'));
    }

    public function everythingSetUpShowsFourGreenBadges(): void
    {
        $html = $this->render([
            'homecare_auto_invoice_enabled' => '1',
            'stop_homecare_signing_up' => '0',
            'turnstile_secret_key' => 'a-secret',
            'default_invoice_group' => '1',
        ]);

        Assert::same(substr_count($html, 'text-bg-success'), 4);
        Assert::same(substr_count($html, 'text-bg-secondary'), 0);
        Assert::true(str_contains($html, '>On<'));
        Assert::true(str_contains($html, '>Open<'));
    }

    public function anEmptyInstallShowsFourGreyBadges(): void
    {
        $html = $this->render([
            'homecare_auto_invoice_enabled' => '0',
            'stop_homecare_signing_up' => '1',
            'turnstile_secret_key' => '0',
            'default_invoice_group' => '',
        ]);

        Assert::same(substr_count($html, 'text-bg-success'), 0);
        Assert::same(substr_count($html, 'text-bg-secondary'), 4);
        Assert::true(str_contains($html, '>Off<'));
        Assert::true(str_contains($html, '>Closed<'));
        Assert::same(substr_count($html, '>Not set<'), 2);
    }

    public function aBlankOrZeroTurnstileKeyCountsAsNotSetBecauseSignUpRefusesBoth(): void
    {
        foreach (['', '0', '  '] as $secret) {
            $html = $this->render(['turnstile_secret_key' => $secret, 'default_invoice_group' => '1']);

            Assert::same(substr_count($html, '>Not set<'), 1);
        }
    }

    public function theHomeCareSwitchAndTheSignUpSettingAreReadIndependently(): void
    {
        $switchOnSignupClosed = $this->render(['homecare_auto_invoice_enabled' => '1', 'stop_homecare_signing_up' => '1']);
        $switchOffSignupOpen = $this->render(['homecare_auto_invoice_enabled' => '0', 'stop_homecare_signing_up' => '0']);

        Assert::true(str_contains($switchOnSignupClosed, '>On<') && str_contains($switchOnSignupClosed, '>Closed<'));
        Assert::true(str_contains($switchOffSignupOpen, '>Off<') && str_contains($switchOffSignupOpen, '>Open<'));
    }

    public function theRestOfTheTabStillRenders(): void
    {
        $html = $this->render([]);

        Assert::true(str_contains($html, 'Current Run'));
        Assert::true(str_contains($html, 'settings[homecare_auto_invoice_enabled]'));
    }
}
