<?php

declare(strict_types=1);

namespace App\Invoice\Setting;

use App\Infrastructure\Persistence\TaxRate\TaxRate;
use App\Infrastructure\Persistence\Unit\Unit;
use App\Invoice\TaxRate\TaxRateRepository;
use App\Invoice\Unit\UnitRepository;

/**
 * A fresh install has no tax rate and no unit, yet every Product needs both.
 * They used to come only with the optional test data.
 *
 * - Without VAT registration, a Zero rate (0%) is added when there is no
 *   tax rate at all.
 * - With VAT registration, a Standard rate (20%, the default) is added as
 *   well, when no rate above zero exists yet.
 * - A unit called "visit" is added when there is no unit.
 *
 * Nothing that exists is changed or added twice.
 */
final readonly class DefaultTaxRatesAndUnit
{
    public const string ZERO_RATE_NAME = 'Zero';

    public const string STANDARD_RATE_NAME = 'Standard';

    public const float STANDARD_RATE_PERCENT = 20.0;

    public const string UNIT_NAME = 'visit';

    public const string UNIT_NAME_PLURAL = 'visits';

    public function __construct(
        private TaxRateRepository $taxRates,
        private UnitRepository $units,
        private SettingRepository $settings,
    ) {
    }

    /**
     * Only an explicit '0' is without VAT registration, as VatModeGuard has it.
     */
    public function ensureTaxRatesForCurrentSetting(): void
    {
        $this->ensureTaxRates(
            $this->settings->getSetting(VatModeGuard::VAT_SETTING) !== '0',
        );
    }

    /**
     * Called with the settings posted from the Settings page: only a post
     * that carries the VAT setting touches the tax rates.
     *
     * @param array<string, string> $settings
     */
    public function ensureForSubmitted(array $settings): void
    {
        if (!isset($settings[VatModeGuard::VAT_SETTING])) {
            return;
        }
        $this->ensureTaxRates($settings[VatModeGuard::VAT_SETTING] === '1');
    }

    public function ensureTaxRates(bool $vatRegistered): void
    {
        $count = $this->taxRates->repoCountAll();
        if ($count === 0) {
            $this->addRate(self::ZERO_RATE_NAME, 0.0, !$vatRegistered);
        }
        if ($vatRegistered && !$this->hasRateAboveZero()) {
            $this->addRate(
                self::STANDARD_RATE_NAME,
                self::STANDARD_RATE_PERCENT,
                true,
            );
        }
    }

    public function ensureUnit(): void
    {
        if (null !== $this->units->repoFirstByIdQuery()) {
            return;
        }
        $unit = new Unit();
        $unit->setUnitName(self::UNIT_NAME);
        $unit->setUnitNamePlrl(self::UNIT_NAME_PLURAL);
        $this->units->save($unit);
    }

    private function addRate(string $name, float $percent, bool $default): void
    {
        if ($default) {
            $this->clearDefaults();
        }
        $rate = new TaxRate();
        $rate->setTaxRateName($name);
        $rate->setTaxRatePercent($percent);
        $rate->setTaxRateDefault($default);
        $this->taxRates->save($rate);
    }

    /**
     * Exactly one rate is the default: the one about to be added takes over.
     */
    private function clearDefaults(): void
    {
        $previous = [];
        /** @var TaxRate $rate */
        foreach ($this->taxRates->findAllPreloaded() as $rate) {
            if ($rate->getTaxRateDefault()) {
                $previous[] = $rate;
            }
        }
        foreach ($previous as $rate) {
            $rate->setTaxRateDefault(false);
            $this->taxRates->save($rate);
        }
    }

    private function hasRateAboveZero(): bool
    {
        /** @var TaxRate $rate */
        foreach ($this->taxRates->findAllPreloaded() as $rate) {
            if (($rate->getTaxRatePercent() ?? 0.0) > 0.0) {
                return true;
            }
        }
        return false;
    }
}
