<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Infrastructure\Persistence\Family\Family;
use App\Invoice\Family\FamilyRepository;
use Cycle\ORM\Select;
use Mockery as m;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * A street's coordinates (the start of the street, from its postcode), and the
 * query that lists the streets that have a postcode to look up.
 */
#[Test]
final class FamilyStreetCoordinatesTest
{
    public function aStreetHasNoCoordinatesUntilTheyAreSet(): void
    {
        $street = new Family('Test Street');

        Assert::null($street->getLatitude());
        Assert::null($street->getLongitude());
    }

    public function coordinatesAreSetAndCleared(): void
    {
        $street = new Family('Test Street');

        $street->setCoordinates(51.5, -0.1);
        Assert::same(51.5, $street->getLatitude());
        Assert::same(-0.1, $street->getLongitude());

        $street->setCoordinates(null, null);
        Assert::null($street->getLatitude());
    }

    public function theStreetsWithAPostcodeAreListedInIdOrder(): void
    {
        $street = new Family('Test Street');
        /** @var Select<Family>&m\MockInterface $select */
        $select = m::mock(Select::class);
        $select->shouldReceive('where')
            ->once()->withArgs(['postcode', '!=', null])->andReturnSelf();
        $select->shouldReceive('orderBy')->once()->withArgs(['id'])->andReturnSelf();
        $select->shouldReceive('fetchAll')->once()->andReturn([$street]);
        $writer = TypedMock::of(EntityWriter::class);

        $found = new FamilyRepository($select, $writer)->repoStreetsWithPostcode();

        Assert::same([$street], $found);
    }
}
