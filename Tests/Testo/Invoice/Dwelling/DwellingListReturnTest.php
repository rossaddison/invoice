<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Invoice\Dwelling\DwellingListReturn;
use App\Invoice\Dwelling\DwellingStatusFilter;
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
        Assert::same(DwellingListReturn::build(0, DwellingStatusFilter::Active, 1), []);
    }

    public function aStreetIsCarried(): void
    {
        Assert::same(DwellingListReturn::build(4, DwellingStatusFilter::Active, 1), ['family_id' => '4']);
    }

    public function theInactiveListIsCarried(): void
    {
        Assert::same(DwellingListReturn::build(0, DwellingStatusFilter::Inactive, 1), ['active' => '0']);
    }

    public function theAllChoiceIsCarried(): void
    {
        Assert::same(DwellingListReturn::build(0, DwellingStatusFilter::All, 1), ['active' => 'all']);
        Assert::same(
            DwellingListReturn::fromQueryParams(['active' => 'all', 'page' => '2']),
            ['active' => 'all', 'page' => '2'],
        );
    }

    public function thePullPointsOnlyChoiceIsCarried(): void
    {
        $active = DwellingStatusFilter::Active;
        Assert::same(
            DwellingListReturn::build(0, $active, 1, true),
            ['pull_point' => '1'],
        );
        Assert::same(
            DwellingListReturn::fromQueryParams(['pull_point' => '1']),
            ['pull_point' => '1'],
        );
    }

    public function anyOtherPullPointValueIsDropped(): void
    {
        Assert::same(
            DwellingListReturn::fromQueryParams(['pull_point' => 'yes']),
            [],
        );
    }

    public function aLaterPageIsCarried(): void
    {
        Assert::same(DwellingListReturn::build(0, DwellingStatusFilter::Active, 3), ['page' => '3']);
    }

    public function everythingTogether(): void
    {
        Assert::same(
            DwellingListReturn::build(4, DwellingStatusFilter::Inactive, 2),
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
