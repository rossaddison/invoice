<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Setting;

use App\Infrastructure\Persistence\TaxRate\TaxRate;
use App\Infrastructure\Persistence\Unit\Unit;
use App\Invoice\Setting\DefaultTaxRatesAndUnit;
use App\Invoice\Setting\SettingRepository;
use App\Invoice\TaxRate\TaxRateRepository;
use App\Invoice\Unit\UnitRepository;
use Generator;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Cycle\Reader\EntityReader;

/**
 * A fresh install gets a Zero rate (and a Standard 20% rate under VAT
 * registration) and a "visit" unit, only when none exist.
 */
#[Test]
final class DefaultTaxRatesAndUnitTest
{
    /** @var list<array{string, float, bool}> name, percent, default */
    private array $rates = [];

    /** @var list<string> the unit names saved */
    private array $units = [];

    private function rate(float $percent): TaxRate
    {
        $rate = new TaxRate();
        $rate->setTaxRatePercent($percent);
        return $rate;
    }

    /**
     * @param list<TaxRate> $existingRates
     */
    private function defaults(
        array $existingRates,
        bool $hasUnit = false,
        string $vat = '0',
    ): DefaultTaxRatesAndUnit {
        $this->rates = [];
        $this->units = [];

        /** @var EntityReader&m\MockInterface $reader */
        $reader = m::mock(EntityReader::class);
        $reader->shouldReceive('getIterator')->andReturnUsing(
            static function () use ($existingRates): Generator {
                yield from $existingRates;
            },
        );
        /** @var TaxRateRepository&m\MockInterface $trR */
        $trR = m::mock(TaxRateRepository::class);
        $trR->shouldReceive('repoCountAll')->andReturn(count($existingRates));
        $trR->shouldReceive('findAllPreloaded')->andReturn($reader);
        $trR->shouldReceive('save')->andReturnUsing(
            function (TaxRate $rate): void {
                $this->rates[] = [
                    (string) $rate->getTaxRateName(),
                    (float) $rate->getTaxRatePercent(),
                    $rate->getTaxRateDefault(),
                ];
            },
        );
        /** @var UnitRepository&m\MockInterface $uR */
        $uR = m::mock(UnitRepository::class);
        $uR->shouldReceive('repoFirstByIdQuery')->andReturn(
            $hasUnit ? new Unit() : null,
        );
        $uR->shouldReceive('save')->andReturnUsing(
            function (Unit $unit): void {
                $this->units[] = $unit->getUnitName();
            },
        );
        /** @var SettingRepository&m\MockInterface $sR */
        $sR = m::mock(SettingRepository::class);
        $sR->shouldReceive('getSetting')->andReturn($vat);

        return new DefaultTaxRatesAndUnit($trR, $uR, $sR);
    }

    public function withoutVatAFreshInstallGetsOnlyAZeroRateAsDefault(): void
    {
        $this->defaults([])->ensureTaxRates(false);

        Assert::same($this->rates, [['Zero', 0.0, true]]);
    }

    public function withVatAFreshInstallGetsZeroAndAStandardDefault(): void
    {
        $this->defaults([])->ensureTaxRates(true);

        Assert::same(
            $this->rates,
            [['Zero', 0.0, false], ['Standard', 20.0, true]],
        );
    }

    public function turningVatOnAddsStandardWhenOnlyAZeroRateExists(): void
    {
        $this->defaults([$this->rate(0.0)])->ensureTaxRates(true);

        Assert::same($this->rates, [['Standard', 20.0, true]]);
    }

    public function enablingVatAfterANonVatInstallLeavesOnlyStandardAsDefault(): void
    {
        $zero = $this->rate(0.0);
        $zero->setTaxRateName('Zero');
        $zero->setTaxRateDefault(true);
        $this->defaults([$zero])->ensureTaxRates(true);

        Assert::false($zero->getTaxRateDefault());
        Assert::same(
            $this->rates,
            [['Zero', 0.0, false], ['Standard', 20.0, true]],
        );
    }

    public function itAddsNothingWhenARateAboveZeroAlreadyExists(): void
    {
        $this->defaults([$this->rate(5.0)])->ensureTaxRates(true);
        Assert::count($this->rates, 0);

        $this->defaults([$this->rate(5.0)])->ensureTaxRates(false);
        Assert::count($this->rates, 0);
    }

    public function theCurrentSettingDecidesWhetherStandardIsAdded(): void
    {
        $this->defaults([], false, '0')->ensureTaxRatesForCurrentSetting();
        Assert::count($this->rates, 1);

        $this->defaults([], false, '1')->ensureTaxRatesForCurrentSetting();
        Assert::count($this->rates, 2);
    }

    public function onlyASettingsPostCarryingTheVatSettingTouchesTheRates(): void
    {
        $this->defaults([])->ensureForSubmitted(['business_type' => 'x']);
        Assert::count($this->rates, 0);

        $this->defaults([])->ensureForSubmitted(
            ['enable_vat_registration' => '1'],
        );
        Assert::count($this->rates, 2);

        $this->defaults([])->ensureForSubmitted(
            ['enable_vat_registration' => '0'],
        );
        Assert::same($this->rates, [['Zero', 0.0, true]]);
    }

    public function itAddsAVisitUnitOnlyWhenThereIsNoUnit(): void
    {
        $this->defaults([])->ensureUnit();
        Assert::same($this->units, ['visit']);

        $this->defaults([], true)->ensureUnit();
        Assert::count($this->units, 0);
    }
}
