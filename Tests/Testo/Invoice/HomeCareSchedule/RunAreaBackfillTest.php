<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareSchedule;

use App\Infrastructure\Persistence\CategorySecondary\CategorySecondary;
use App\Infrastructure\Persistence\HomeCareRunDay\HomeCareRunDay;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\HomeCareSchedule\HomeCareRunDayRepositoryInterface;
use App\Invoice\HomeCareSchedule\RunAreaBackfill;
use Mockery as m;
use Testo\Assert;
use Testo\Test;

/**
 * The back-fill that gives each already-scheduled day its run area from its sub-area's parent.
 */
#[Test]
final class RunAreaBackfillTest
{
    public function aDayIsGivenTheRunAreaOfItsSubArea(): void
    {
        $day = new HomeCareRunDay('2026-11-02', 5);
        $runDays = m::mock(HomeCareRunDayRepositoryInterface::class);
        $runDays->shouldReceive('repoWithoutAreaquery')->andReturn([$day]);
        $runDays->shouldReceive('save')->once()->with($day);
        $secondaries = m::mock(CategorySecondaryRepository::class);
        $secondaries->shouldReceive('repoCategorySecondaryQuery')->with(5)->andReturn(new CategorySecondary(5, 3, 'Sub area'));

        $result = (new RunAreaBackfill($runDays, $secondaries))->run();

        Assert::same(3, $day->getCategoryPrimaryId());
        Assert::same(['filled' => 1, 'orphaned' => 0], $result);
    }

    public function aDayWhoseSubAreaIsGoneIsLeftAloneAndCounted(): void
    {
        $day = new HomeCareRunDay('2026-11-03', 99);
        $runDays = m::mock(HomeCareRunDayRepositoryInterface::class);
        $runDays->shouldReceive('repoWithoutAreaquery')->andReturn([$day]);
        $runDays->shouldReceive('save')->never();
        $secondaries = m::mock(CategorySecondaryRepository::class);
        $secondaries->shouldReceive('repoCategorySecondaryQuery')->with(99)->andReturn(null);

        $result = (new RunAreaBackfill($runDays, $secondaries))->run();

        Assert::null($day->getCategoryPrimaryId());
        Assert::same(['filled' => 0, 'orphaned' => 1], $result);
    }

    public function aSubAreaWithoutAnAreaIsCountedNotThrown(): void
    {
        $day = new HomeCareRunDay('2026-11-05', 6);
        $runDays = m::mock(HomeCareRunDayRepositoryInterface::class);
        $runDays->shouldReceive('repoWithoutAreaquery')->andReturn([$day]);
        $runDays->shouldReceive('save')->never();
        $secondaries = m::mock(CategorySecondaryRepository::class);
        $secondaries->shouldReceive('repoCategorySecondaryQuery')->with(6)->andReturn(new CategorySecondary(6, null, 'Loose sub area'));

        $result = (new RunAreaBackfill($runDays, $secondaries))->run();

        Assert::null($day->getCategoryPrimaryId());
        Assert::same(['filled' => 0, 'orphaned' => 1], $result);
    }

    public function reschedulingToAnotherSubAreaClearsTheStaleRunArea(): void
    {
        $day = new HomeCareRunDay('2026-11-06', 5);
        $day->setCategoryPrimaryId(3);

        $day->reschedule(5, [1]);
        Assert::same(3, $day->getCategoryPrimaryId());

        $day->reschedule(8, [1]);
        Assert::null($day->getCategoryPrimaryId());
    }

    public function nothingToDoWhenEveryDayAlreadyHasAnArea(): void
    {
        $runDays = m::mock(HomeCareRunDayRepositoryInterface::class);
        $runDays->shouldReceive('repoWithoutAreaquery')->andReturn([]);
        $runDays->shouldReceive('save')->never();
        $secondaries = m::mock(CategorySecondaryRepository::class);
        $secondaries->shouldReceive('repoCategorySecondaryQuery')->never();

        $result = (new RunAreaBackfill($runDays, $secondaries))->run();

        Assert::same(['filled' => 0, 'orphaned' => 0], $result);
    }

    public function aNewDayHasNoRunAreaUntilOneIsGiven(): void
    {
        $day = new HomeCareRunDay('2026-11-04', 5);
        Assert::null($day->getCategoryPrimaryId());

        $day->setCategoryPrimaryId(7);
        Assert::same(7, $day->getCategoryPrimaryId());
    }
}
