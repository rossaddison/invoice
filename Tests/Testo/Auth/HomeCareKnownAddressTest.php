<?php

declare(strict_types=1);

namespace Tests\Testo\Auth;

use App\Auth\Form\HomeCareSignupForm;
use App\Auth\HomeCareKnownAddress;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\Dwelling\DwellingRepository;
use App\Invoice\Family\FamilyRepository;
use Mockery as m;
use Testo\Assert;
use Testo\Test;

/**
 * The signup only accepts a street and house number staff have already entered: it must never create either.
 */
#[Test]
final class HomeCareKnownAddressTest
{
    private const int AREA = 4;
    private const int NO_AREA = HomeCareSignupForm::NEW_AREA_SECONDARY_CATEGORY_ID;

    private function family(int $id): Family
    {
        /** @var Family&m\MockInterface $family */
        $family = m::mock(Family::class);
        $family->shouldReceive('reqId')->andReturn($id);
        return $family;
    }

    public function blankStreetOrNumberFindsNothingAndAsksNobody(): void
    {
        /** @var FamilyRepository&m\MockInterface $families */
        $families = m::mock(FamilyRepository::class);
        /** @var DwellingRepository&m\MockInterface $dwellings */
        $dwellings = m::mock(DwellingRepository::class);
        $known = new HomeCareKnownAddress($families, $dwellings);

        Assert::null($known->find('  ', '12', self::AREA));
        Assert::null($known->find('Virtual Road', ' ', self::AREA));
    }

    public function findsTheDwellingOnTheStreetOfTheChosenArea(): void
    {
        $dwelling = new Dwelling();
        /** @var FamilyRepository&m\MockInterface $families */
        $families = m::mock(FamilyRepository::class);
        $families->shouldReceive('repoFamilyByNameAndSecondaryCategoryQuery')
            ->with('Virtual Road', self::AREA)->andReturn($this->family(10));
        /** @var DwellingRepository&m\MockInterface $dwellings */
        $dwellings = m::mock(DwellingRepository::class);
        $dwellings->shouldReceive('repoDwellingByFamilyIdAndHouseNumberQuery')->with(10, 12, 'A')->andReturn($dwelling);

        Assert::same((new HomeCareKnownAddress($families, $dwellings))->find(' Virtual Road ', ' 12a ', self::AREA), $dwelling);
    }

    public function anUnknownStreetInTheChosenAreaFindsNothing(): void
    {
        /** @var FamilyRepository&m\MockInterface $families */
        $families = m::mock(FamilyRepository::class);
        $families->shouldReceive('repoFamilyByNameAndSecondaryCategoryQuery')->andReturn(null);
        /** @var DwellingRepository&m\MockInterface $dwellings */
        $dwellings = m::mock(DwellingRepository::class);
        $dwellings->shouldNotReceive('repoDwellingByFamilyIdAndHouseNumberQuery');

        Assert::null((new HomeCareKnownAddress($families, $dwellings))->find('Madeup Road', '1', self::AREA));
    }

    public function aHouseNumberStaffHaveNotEnteredOnARealStreetFindsNothing(): void
    {
        /** @var FamilyRepository&m\MockInterface $families */
        $families = m::mock(FamilyRepository::class);
        $families->shouldReceive('repoFamilyByNameAndSecondaryCategoryQuery')->andReturn($this->family(10));
        /** @var DwellingRepository&m\MockInterface $dwellings */
        $dwellings = m::mock(DwellingRepository::class);
        $dwellings->shouldReceive('repoDwellingByFamilyIdAndHouseNumberQuery')->with(10, 99, null)->andReturn(null);

        Assert::null((new HomeCareKnownAddress($families, $dwellings))->find('Virtual Road', '99', self::AREA));
    }

    public function whenTheAreaIsNotKnownAStreetOfThatNameInAnyAreaCounts(): void
    {
        $dwelling = new Dwelling();
        /** @var FamilyRepository&m\MockInterface $families */
        $families = m::mock(FamilyRepository::class);
        $families->shouldReceive('repoFamiliesByNameQuery')->with('Virtual Road')
            ->andReturn([$this->family(10), $this->family(11)]);
        /** @var DwellingRepository&m\MockInterface $dwellings */
        $dwellings = m::mock(DwellingRepository::class);
        // the first street of that name has no such house, the second does
        $dwellings->shouldReceive('repoDwellingByFamilyIdAndHouseNumberQuery')->with(10, 7, null)->andReturn(null);
        $dwellings->shouldReceive('repoDwellingByFamilyIdAndHouseNumberQuery')->with(11, 7, null)->andReturn($dwelling);

        Assert::same((new HomeCareKnownAddress($families, $dwellings))->find('Virtual Road', '7', self::NO_AREA), $dwelling);
    }

    public function aNamedDwellingIsFoundByItsName(): void
    {
        $dwelling = new Dwelling();
        /** @var FamilyRepository&m\MockInterface $families */
        $families = m::mock(FamilyRepository::class);
        $families->shouldReceive('repoFamilyByNameAndSecondaryCategoryQuery')->andReturn($this->family(10));
        /** @var DwellingRepository&m\MockInterface $dwellings */
        $dwellings = m::mock(DwellingRepository::class);
        $dwellings->shouldReceive('repoDwellingByFamilyIdAndHouseNumberQuery')->with(10, 0, 'ROSE ')->andReturn(null);
        $dwellings->shouldReceive('repoDwellingByFamilyIdAndNameQuery')->with(10, 'Rose Cottage')->andReturn($dwelling);

        Assert::same((new HomeCareKnownAddress($families, $dwellings))->find('Virtual Road', 'Rose Cottage', self::AREA), $dwelling);
    }
}
