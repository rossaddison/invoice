<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Invoice\Dwelling\DwellingStatusFilter as Filter;
use Testo\Assert;
use Testo\Test;

/**
 * The dwelling list shows the active dwellings, the inactive ones or all of
 * them, chosen with ?active=1, ?active=0 or ?active=all. Active is the default.
 */
#[Test]
final class DwellingStatusFilterTest
{
    public function theThreeValuesAreRead(): void
    {
        Assert::same(Filter::fromQuery('1'), Filter::Active);
        Assert::same(Filter::fromQuery('0'), Filter::Inactive);
        Assert::same(Filter::fromQuery('all'), Filter::All);
    }

    public function anythingElseIsTheDefault(): void
    {
        Assert::same(Filter::fromQuery(null), Filter::Active);
        Assert::same(Filter::fromQuery('yes'), Filter::Active);
        Assert::same(Filter::fromQuery(['0']), Filter::Active);
    }

    public function allMatchesEveryDwellingAndTheOthersOneFlag(): void
    {
        Assert::same(Filter::Active->activeFlag(), true);
        Assert::same(Filter::Inactive->activeFlag(), false);
        Assert::same(Filter::All->activeFlag(), null);
    }

    public function onlyAChoiceOtherThanTheDefaultGoesOnTheAddress(): void
    {
        Assert::same(Filter::Active->query(), []);
        Assert::same(Filter::Inactive->query(), ['active' => '0']);
        Assert::same(Filter::All->query(), ['active' => 'all']);
    }

    public function everyChoiceHasALabel(): void
    {
        $keys = array_map(
            static fn (Filter $choice): string => $choice->labelKey(),
            Filter::cases(),
        );

        Assert::same($keys, ['active', 'inactive', 'all']);
    }
}
