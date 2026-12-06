<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Dwelling\DwellingForm;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Dwelling\DwellingService;
use Mockery as m;
use Testo\Assert;
use Testo\Test;

/**
 * A dwelling may have an outside water point. It is off until someone says so, it is saved from the form (an unticked
 * box posts "0"), a save that does not post it leaves it alone, and a dwelling read before the column exists reads as
 * off. Virtual data only.
 */
#[Test]
final class DwellingWaterPointTest
{
    private function service(): DwellingService
    {
        /** @var DwellingRepository<Dwelling>&m\MockInterface $repository */
        $repository = m::mock(DwellingRepository::class);
        $repository->shouldReceive('save');
        /** @var ClientDwellingRepository<Client>&m\MockInterface $clients */
        $clients = m::mock(ClientDwellingRepository::class);

        return new DwellingService($repository, $clients);
    }

    public function aNewDwellingHasNoWaterPoint(): void
    {
        Assert::false(new Dwelling()->hasWaterPoint());
    }

    public function aDwellingBuiltWithoutItsConstructorHasNoWaterPoint(): void
    {
        $dwelling = new \ReflectionClass(Dwelling::class)->newInstanceWithoutConstructor();

        Assert::false($dwelling->hasWaterPoint());
    }

    public function aTickedBoxSavesIt(): void
    {
        $dwelling = new Dwelling();

        $this->service()->saveDwelling($dwelling, ['water_point' => '1']);

        Assert::true($dwelling->hasWaterPoint());
    }

    public function anUntickedBoxClearsIt(): void
    {
        $dwelling = new Dwelling();
        $dwelling->setWaterPoint(true);

        $this->service()->saveDwelling($dwelling, ['water_point' => '0']);

        Assert::false($dwelling->hasWaterPoint());
    }

    public function aSaveThatDoesNotPostItLeavesItAlone(): void
    {
        $dwelling = new Dwelling();
        $dwelling->setWaterPoint(true);

        $this->service()->saveDwelling($dwelling, ['pull_point' => '1']);

        Assert::true($dwelling->hasWaterPoint());
    }

    public function theFormShowsIt(): void
    {
        $dwelling = new Dwelling(family_id: 5, house_number_numeric: 1);
        $dwelling->setWaterPoint(true);

        Assert::true(DwellingForm::show($dwelling)->hasWaterPoint());
        Assert::false(new DwellingForm()->hasWaterPoint());
    }
}
