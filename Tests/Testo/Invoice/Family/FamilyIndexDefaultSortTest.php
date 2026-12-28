<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Invoice\Family\FamilyController;
use Testo\Assert;
use Testo\Test;
use Yiisoft\Data\Reader\Sort;

/**
 * The family list opens in the order the work is done: category primary, then
 * category secondary, then the street's place in the run. A column heading
 * still replaces it. Virtual data only.
 */
#[Test]
final class FamilyIndexDefaultSortTest
{
    /** @return list<string> the fields in the order the query sorts them */
    private function sortedBy(Sort $sort): array
    {
        return array_map('strval', array_keys($sort->getCriteria()));
    }

    public function theListOpensByPrimaryThenSecondaryThenStreetOrder(): void
    {
        $sort = FamilyController::sortFor(FamilyController::DEFAULT_SORT);

        Assert::same(
            array_slice($this->sortedBy($sort), 0, 3),
            ['category_primary_id', 'category_secondary_id', 'street_sort_order'],
        );
        Assert::same(
            $sort->getOrder(),
            [
                'category_primary_id' => 'asc',
                'category_secondary_id' => 'asc',
                'street_sort_order' => 'asc',
                'id' => 'asc',
            ],
        );
    }

    public function streetsThatTieKeepOneOrderBecauseTheIdComesLast(): void
    {
        $sort = FamilyController::sortFor(FamilyController::DEFAULT_SORT);

        Assert::same(array_slice($this->sortedBy($sort), 0, 4)[3], 'id');
        Assert::same(array_key_last($sort->getOrder()), 'id');
    }

    public function aColumnHeadingStillReplacesTheDefault(): void
    {
        $sort = FamilyController::sortFor('-family_name');

        Assert::same($sort->getOrder(), ['family_name' => 'desc']);
        Assert::same($this->sortedBy($sort)[0], 'family_name');
    }

    public function aFieldThatIsNotListedIsNotSorted(): void
    {
        $sort = FamilyController::sortFor('password');

        Assert::false(in_array('password', $this->sortedBy($sort), true));
    }
}
