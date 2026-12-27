<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Dwelling\DwellingForm;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Dwelling\DwellingService;
use App\Invoice\Family\FamilyForm;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Family\FamilyService;
use Mockery as m;
use ReflectionClass;
use Testo\Assert;
use Testo\Test;

/**
 * A street and a dwelling may be marked "contracted". It is off until someone
 * says so, it is saved from the form (an unticked box posts "0"), a save that
 * does not post it leaves it alone, and a record read before the column exists
 * reads as off. Virtual data only.
 */
#[Test]
final class ContractedFlagTest
{
    private function familyService(): FamilyService
    {
        /** @var FamilyRepository&m\MockInterface $repository */
        $repository = m::mock(FamilyRepository::class);
        $repository->shouldReceive('save');

        return new FamilyService($repository);
    }

    private function dwellingService(): DwellingService
    {
        /** @var DwellingRepository&m\MockInterface $repository */
        $repository = m::mock(DwellingRepository::class);
        $repository->shouldReceive('save');
        /** @var ClientDwellingRepository&m\MockInterface $clients */
        $clients = m::mock(ClientDwellingRepository::class);

        return new DwellingService($repository, $clients);
    }

    public function aNewStreetIsNotContracted(): void
    {
        Assert::false(new Family()->isContracted());
    }

    public function aStreetBuiltWithoutItsConstructorIsNotContracted(): void
    {
        $family = new ReflectionClass(Family::class)
            ->newInstanceWithoutConstructor();

        Assert::false($family->isContracted());
    }

    public function aTickedBoxMarksTheStreet(): void
    {
        $family = new Family();

        $this->familyService()->saveFamily($family, ['contracted' => '1']);

        Assert::true($family->isContracted());
    }

    public function anUntickedBoxClearsTheStreet(): void
    {
        $family = new Family();
        $family->setContracted(true);

        $this->familyService()->saveFamily($family, ['contracted' => '0']);

        Assert::false($family->isContracted());
    }

    public function aStreetSaveThatDoesNotPostItLeavesItAlone(): void
    {
        $family = new Family();
        $family->setContracted(true);

        $this->familyService()->saveFamily($family, ['family_name' => 'Test']);

        Assert::true($family->isContracted());
    }

    public function theStreetFormShowsIt(): void
    {
        $family = new Family();
        $family->setContracted(true);

        Assert::true(FamilyForm::show($family)->isContracted());
        Assert::false(new FamilyForm()->isContracted());
    }

    public function aNewDwellingIsNotContracted(): void
    {
        Assert::false(new Dwelling()->isContracted());
    }

    public function aDwellingBuiltWithoutItsConstructorIsNotContracted(): void
    {
        $dwelling = new ReflectionClass(Dwelling::class)
            ->newInstanceWithoutConstructor();

        Assert::false($dwelling->isContracted());
    }

    public function aTickedBoxMarksTheDwelling(): void
    {
        $dwelling = new Dwelling();

        $this->dwellingService()->saveDwelling(
            $dwelling,
            ['contracted' => '1'],
        );

        Assert::true($dwelling->isContracted());
    }

    public function anUntickedBoxClearsTheDwelling(): void
    {
        $dwelling = new Dwelling();
        $dwelling->setContracted(true);

        $this->dwellingService()->saveDwelling(
            $dwelling,
            ['contracted' => '0'],
        );

        Assert::false($dwelling->isContracted());
    }

    public function aDwellingSaveThatDoesNotPostItLeavesItAlone(): void
    {
        $dwelling = new Dwelling();
        $dwelling->setContracted(true);

        $this->dwellingService()->saveDwelling(
            $dwelling,
            ['pull_point' => '1'],
        );

        Assert::true($dwelling->isContracted());
    }

    public function theDwellingFormShowsIt(): void
    {
        $dwelling = new Dwelling(family_id: 5, house_number_numeric: 1);
        $dwelling->setContracted(true);

        Assert::true(DwellingForm::show($dwelling)->isContracted());
        Assert::false(new DwellingForm()->isContracted());
    }
}
