<?php

declare(strict_types=1);

namespace App\Invoice\Setting\Trait;

use App\Invoice\PaymentInformation\Service\StripeKeyMessage;
use App\Invoice\PaymentInformation\Service\StripeKeySettingsGuard;

/**
 * Extracted from SettingController purely to stay within SonarQube's
 * php:S1448 method-count ceiling (20) — see SettingCheckboxArrayTrait.
 * Expects the consuming class to provide $this->sR, $this->translator and flashMessage().
 */
trait SettingStripeKeyTrait
{
    /**
     * Stripe's mode comes from its key prefix alone (see StripeKeySettingsGuard), so a Stripe key that is the wrong
     * kind, or for a different mode than the key beside it, is dropped from the save and explained; every other
     * setting is still saved. A live key that is accepted gets a warning.
     *
     * @param array<string, string> $settings
     * @return array<string, string>
     */
    private function withoutRejectedStripeKeys(array $settings): array
    {
        $check = StripeKeySettingsGuard::check(
            $settings,
            (string) $this->sR->decode($this->sR->getSetting(StripeKeySettingsGuard::SECRET_KEY)),
            (string) $this->sR->decode($this->sR->getSetting(StripeKeySettingsGuard::PUBLISHABLE_KEY)),
        );
        foreach ($check->errors as $error) {
            $this->flashMessage('danger', $this->translatedStripeKeyMessage($error));
        }
        foreach ($check->warnings as $warning) {
            $this->flashMessage('warning', $this->translatedStripeKeyMessage($warning));
        }
        foreach ($check->rejectedKeys as $rejectedKey) {
            unset($settings[$rejectedKey]);
        }
        return $settings;
    }

    private function translatedStripeKeyMessage(StripeKeyMessage $message): string
    {
        return sprintf(
            $this->translator->translate($message->key),
            ...array_map(fn (string $argKey): string => $this->translator->translate($argKey), $message->argKeys),
        );
    }
}
