<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Dwelling\DwellingForm;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Dwelling\DwellingService;
use App\Invoice\Family\FamilyController;
use App\Invoice\Family\FamilyForm;
use App\Invoice\Family\FamilyRepository;
use App\Invoice\Family\FamilyService;
use App\Invoice\Family\Widget\FamilyListWidget;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use Mockery as m;
use ReflectionClass;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;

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

        Assert::true(FamilyForm::show($family)->contracted);
        Assert::false(new FamilyForm()->contracted);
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

        Assert::true(DwellingForm::show($dwelling)->contracted);
        Assert::false(new DwellingForm()->contracted);
    }
    private function contractedCell(Family $family): string
    {
        $urls = TypedMock::of(UrlGeneratorInterface::class);
        $texts = TypedMock::of(TranslatorInterface::class);
        $texts->shouldReceive('translate')
            ->andReturnUsing(static fn (string $id): string => $id);
        // only built here, never called, so uninitialised copies are enough
        $primaries = new ReflectionClass(CategoryPrimaryRepository::class)
            ->newInstanceWithoutConstructor();
        $secondaries = new ReflectionClass(CategorySecondaryRepository::class)
            ->newInstanceWithoutConstructor();
        $widget = new FamilyListWidget(new CurrentRoute(), $urls, $texts)
            ->withCpR($primaries)
            ->withCsR($secondaries);
        /** @var list<object> $columns */
        $columns = new \ReflectionMethod($widget, 'buildColumns')
            ->invoke($widget);
        foreach ($columns as $column) {
            if ($column instanceof DataColumn
                && $column->property === 'contracted') {
                Assert::same($column->header, 'contracted');
                /** @var callable(Family): string $content */
                $content = $column->content;

                return $content($family);
            }
        }

        return 'no contracted column';
    }

    /** @return DataColumn<*> */
    private function streetOrderColumn(): DataColumn
    {
        $urls = TypedMock::of(UrlGeneratorInterface::class);
        $texts = TypedMock::of(TranslatorInterface::class);
        $texts->shouldReceive('translate')
            ->andReturnUsing(static fn (string $id): string => $id);
        $cp = new ReflectionClass(CategoryPrimaryRepository::class)
            ->newInstanceWithoutConstructor();
        $cs = new ReflectionClass(CategorySecondaryRepository::class)
            ->newInstanceWithoutConstructor();
        $widget = new FamilyListWidget(new CurrentRoute(), $urls, $texts)
            ->withCpR($cp)
            ->withCsR($cs);
        /** @var list<object> $columns */
        $columns = new \ReflectionMethod($widget, 'buildColumns')
            ->invoke($widget);
        foreach ($columns as $column) {
            if ($column instanceof DataColumn
                && $column->property === 'street_sort_order') {
                return $column;
            }
        }

        throw new \LogicException('no street order column');
    }

    public function theStreetListHasASortableStreetOrderColumn(): void
    {
        $column = $this->streetOrderColumn();

        Assert::same($column->header, 'street.sort.order');
        Assert::true($column->withSorting);
        Assert::true(in_array('street_sort_order', FamilyController::SORTABLE, true));
    }

    public function theStreetOrderColumnShowsTheStreetsPlaceInTheRun(): void
    {
        $family = new Family(street_sort_order: 7);
        /** @var callable(Family): string $content */
        $content = $this->streetOrderColumn()->content;

        Assert::same($content($family), '7');
        Assert::same($content(new Family()), '');
    }

    public function theStreetListTicksAContractedStreet(): void
    {
        $family = new Family();
        $family->setContracted(true);

        Assert::same($this->contractedCell($family), '✔');
    }

    public function theStreetListLeavesAnOrdinaryStreetBlank(): void
    {
        Assert::same($this->contractedCell(new Family()), '');
    }
}
