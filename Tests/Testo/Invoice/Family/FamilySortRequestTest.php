<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Invoice\Family\FamilyController;
use App\Invoice\Family\FamilySortRequest;
use Testo\Assert;
use Testo\Test;

/**
 * A click on a header of the family list sorts by that column first, the rest
 * of the default sort breaking ties; further clicks flip it, then go back to
 * the default.
 */
#[Test]
final class FamilySortRequestTest
{
    private const string DEFAULT = FamilyController::DEFAULT_SORT;

    private function normalise(string $requested): string
    {
        return FamilySortRequest::normalise($requested, self::DEFAULT);
    }

    public function noSortOpensTheDefault(): void
    {
        Assert::same($this->normalise(''), self::DEFAULT);
        Assert::same($this->normalise(self::DEFAULT), self::DEFAULT);
    }

    public function theFirstClickOnStreetOrderSortsByItAscending(): void
    {
        $clicked = 'category_primary_id,category_secondary_id,-street_sort_order,id';

        Assert::same(
            $this->normalise($clicked),
            'street_sort_order,category_primary_id,category_secondary_id,id',
        );
    }

    public function theSecondClickFlipsItAndTheThirdGoesBack(): void
    {
        $flipped = '-street_sort_order,category_primary_id,category_secondary_id,id';
        $removed = 'category_primary_id,category_secondary_id,id';

        Assert::same($this->normalise($flipped), $flipped);
        Assert::same($this->normalise($removed), self::DEFAULT);
    }

    public function aClickOnAColumnOutsideTheDefaultSortsByItFirst(): void
    {
        $clicked = self::DEFAULT . ',family_name';

        Assert::same($this->normalise($clicked), 'family_name,' . self::DEFAULT);
        Assert::same(
            $this->normalise('-family_name,' . self::DEFAULT),
            '-family_name,' . self::DEFAULT,
        );
    }

    public function anExplicitSingleColumnSortIsKept(): void
    {
        Assert::same($this->normalise('-family_name'), '-family_name');
        Assert::same($this->normalise('family_name,id'), 'family_name,id');
    }

    public function aSortedPageKeepsItsSortWhenPaged(): void
    {
        $sorted = 'street_sort_order,category_primary_id,category_secondary_id,id';

        Assert::same($this->normalise($sorted), $sorted);
    }

    public function aClickOnAnotherColumnOfTheDefaultMovesItFirst(): void
    {
        $clicked = 'category_primary_id,-category_secondary_id,street_sort_order,id';

        Assert::same(
            $this->normalise($clicked),
            'category_secondary_id,category_primary_id,street_sort_order,id',
        );
    }
}
