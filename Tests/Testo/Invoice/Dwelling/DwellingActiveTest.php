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
 * A dwelling is active until it is made inactive. The flag is saved from the form (an unticked box posts "0"), a save
 * that does not post it leaves it alone (the pull point toggle posts only its own field), and a dwelling read before
 * the column exists is active. Virtual data only.
 */
#[Test]
final class DwellingActiveTest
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

    public function aNewDwellingIsActive(): void
    {
        Assert::true(new Dwelling()->isActive());
    }

    public function aDwellingBuiltWithoutItsConstructorIsActive(): void
    {
        $dwelling = new \ReflectionClass(Dwelling::class)->newInstanceWithoutConstructor();

        Assert::true($dwelling->isActive());
    }

    public function anUntickedBoxMakesItInactive(): void
    {
        $dwelling = new Dwelling();

        $this->service()->saveDwelling($dwelling, ['active' => '0']);

        Assert::false($dwelling->isActive());
    }

    public function aTickedBoxMakesItActiveAgain(): void
    {
        $dwelling = new Dwelling();
        $dwelling->setActive(false);

        $this->service()->saveDwelling($dwelling, ['active' => '1']);

        Assert::true($dwelling->isActive());
    }

    public function aSaveThatDoesNotPostItLeavesItAlone(): void
    {
        $dwelling = new Dwelling();
        $dwelling->setActive(false);

        $this->service()->saveDwelling($dwelling, ['pull_point' => '1']);

        Assert::false($dwelling->isActive());
    }

    public function theFormShowsIt(): void
    {
        $dwelling = new Dwelling(family_id: 5, house_number_numeric: 1);
        $dwelling->setActive(false);

        Assert::false(DwellingForm::show($dwelling)->isActive());
        Assert::true(new DwellingForm()->isActive());
    }
}
