<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Invoice\Dwelling\DwellingListReturn;
use Testo\Assert;
use Testo\Test;

/**
 * The dwelling list's street, Active/Inactive choice and page ride from the list to a dwelling's edit page and back, so
 * a save returns to where the person was. Only values that differ from the default are kept.
 */
#[Test]
final class DwellingListReturnTest
{
    public function aPlainListHasNothingToCarry(): void
    {
        Assert::same(DwellingListReturn::build(0, true, 1), []);
    }

    public function aStreetIsCarried(): void
    {
        Assert::same(DwellingListReturn::build(4, true, 1), ['family_id' => '4']);
    }

    public function theInactiveListIsCarried(): void
    {
        Assert::same(DwellingListReturn::build(0, false, 1), ['active' => '0']);
    }

    public function aLaterPageIsCarried(): void
    {
        Assert::same(DwellingListReturn::build(0, true, 3), ['page' => '3']);
    }

    public function everythingTogether(): void
    {
        Assert::same(
            DwellingListReturn::build(4, false, 2),
            ['family_id' => '4', 'active' => '0', 'page' => '2'],
        );
    }

    public function itReadsTheValuesBackFromARequestQuery(): void
    {
        Assert::same(
            DwellingListReturn::fromQueryParams(['family_id' => '4', 'active' => '0', 'page' => '2']),
            ['family_id' => '4', 'active' => '0', 'page' => '2'],
        );
    }

    public function anEmptyQueryReadsAsTheDefault(): void
    {
        Assert::same(DwellingListReturn::fromQueryParams([]), []);
    }

    public function anythingThatIsNotAPlainNumberIsDropped(): void
    {
        Assert::same(
            DwellingListReturn::fromQueryParams(['family_id' => '4; DROP', 'active' => 'yes', 'page' => ['2'], 'x' => '1']),
            [],
        );
    }

    public function aZeroOrNegativeStreetOrPageIsDropped(): void
    {
        Assert::same(DwellingListReturn::fromQueryParams(['family_id' => '0', 'page' => '-1']), []);
    }
}
