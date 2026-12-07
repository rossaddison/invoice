<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Infrastructure\Persistence\Dwelling\Dwelling;
use Testo\Assert;
use Testo\Test;

/**
 * A named dwelling ("Rose Cottage") has house number 0 and keeps its name as the flat/unit; it shows its name where a
 * numbered one shows its number. Virtual data only.
 */
#[Test]
final class DwellingNamedTest
{
    public function aNumberedDwellingShowsItsNumberAndSuffix(): void
    {
        Assert::same((new Dwelling(house_number_numeric: 12, house_number_suffix: 'A'))->getHouseNumberDisplay(), '12A');
    }

    public function aNamedDwellingShowsItsName(): void
    {
        $dwelling = new Dwelling(house_number_numeric: 0, flat_unit: 'Virtual Cottage');

        Assert::same($dwelling->getHouseNumberDisplay(), 'Virtual Cottage');
    }

    public function aFlatInANumberedHouseDoesNotReplaceTheNumber(): void
    {
        $dwelling = new Dwelling(house_number_numeric: 12, flat_unit: 'Flat 2');

        Assert::same($dwelling->getHouseNumberDisplay(), '12');
    }

    public function aDwellingWithNeitherNumberNorNameShowsZero(): void
    {
        Assert::same((new Dwelling())->getHouseNumberDisplay(), '0');
    }
}
