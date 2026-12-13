<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\HomeCareSchedule;

use App\Infrastructure\Persistence\CategorySecondary\CategorySecondary;
use App\Infrastructure\Persistence\HomeCareRunDay\HomeCareRunDay;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\HomeCareSchedule\HomeCareRunDayRepositoryInterface;
use App\Invoice\HomeCareSchedule\RunCalendarService;
use Mockery as m;
use Testo\Assert;
use Testo\Test;

/**
 * The run calendar: which run is cleaned on a date, and by which crew.
 */
#[Test]
final class RunCalendarServiceTest
{
    private function repository(): HomeCareRunDayRepositoryInterface&m\MockInterface
    {
        /** @var HomeCareRunDayRepositoryInterface&m\MockInterface $repository */
        $repository = m::mock(HomeCareRunDayRepositoryInterface::class);
        return $repository;
    }

    /**
     * Sub-areas that all belong to the given run area (sub-area 6 and any other id: area 3 unless told otherwise).
     */
    private function subAreas(?int $areaId = 3): CategorySecondaryRepository&m\MockInterface
    {
        /** @var CategorySecondaryRepository&m\MockInterface $subAreas */
        $subAreas = m::mock(CategorySecondaryRepository::class);
        $subAreas->shouldReceive('repoCategorySecondaryQuery')->andReturnUsing(
            static fn (int $id): CategorySecondary => new CategorySecondary($id, $areaId, 'Sub area ' . $id),
        );
        return $subAreas;
    }

    public function aNewDayIsSavedWithItsRunAndCrewInOrder(): void
    {
        $repository = $this->repository();
        $repository->shouldReceive('repoDatequery')->with('2026-11-02')->andReturn(null);
        $saved = null;
        $repository->shouldReceive('save')->once()->andReturnUsing(static function (HomeCareRunDay $d) use (&$saved): void {
            $saved = $d;
        });

        $new = (new RunCalendarService($repository, $this->subAreas()))->schedule('2026-11-02', 5, [13, 12, 11], 'bad weather swap');

        Assert::true($new);
        Assert::same($saved?->getRunDate(), '2026-11-02');
        Assert::same($saved?->getCategorySecondaryId(), 5);
        Assert::same($saved?->getCrewWorkerIds(), [13, 12, 11]);
        Assert::same($saved?->getNotes(), 'bad weather swap');
    }

    public function schedulingAnExistingDateChangesItInsteadOfAddingASecond(): void
    {
        $existing = new HomeCareRunDay('2026-11-02', 5, '13,12');
        $repository = $this->repository();
        $repository->shouldReceive('repoDatequery')->with('2026-11-02')->andReturn($existing);
        $repository->shouldReceive('save')->once()->with($existing);

        $new = (new RunCalendarService($repository, $this->subAreas()))->schedule('2026-11-02', 6, [11]);

        Assert::false($new);
        Assert::same($existing->getCategorySecondaryId(), 6);
        Assert::same($existing->getCrewWorkerIds(), [11]);
    }

    public function aNewDayTakesTheRunAreaOfItsSubArea(): void
    {
        $repository = $this->repository();
        $repository->shouldReceive('repoDatequery')->andReturn(null);
        $saved = null;
        $repository->shouldReceive('save')->andReturnUsing(static function (HomeCareRunDay $d) use (&$saved): void {
            $saved = $d;
        });

        (new RunCalendarService($repository, $this->subAreas(7)))->schedule('2026-11-02', 5, [11]);

        Assert::same($saved?->getCategoryPrimaryId(), 7);
    }

    public function reschedulingToASubAreaInAnotherAreaMovesTheDayToThatArea(): void
    {
        $existing = new HomeCareRunDay('2026-11-02', 5, '11', null, 3);
        $repository = $this->repository();
        $repository->shouldReceive('repoDatequery')->andReturn($existing);
        $repository->shouldReceive('save')->once()->with($existing);

        (new RunCalendarService($repository, $this->subAreas(9)))->schedule('2026-11-02', 8, [11]);

        Assert::same($existing->getCategoryPrimaryId(), 9);
    }

    public function aSubAreaWithoutAnAreaLeavesTheDayWithoutOne(): void
    {
        $existing = new HomeCareRunDay('2026-11-02', 5, '11', null, 3);
        $repository = $this->repository();
        $repository->shouldReceive('repoDatequery')->andReturn($existing);
        $repository->shouldReceive('save')->once();

        (new RunCalendarService($repository, $this->subAreas(null)))->schedule('2026-11-02', 8, [11]);

        Assert::null($existing->getCategoryPrimaryId());
    }

    public function aCrewIsCutToThreeDistinctWorkersAndBlankIdsAreDropped(): void
    {
        $repository = $this->repository();
        $repository->shouldReceive('repoDatequery')->andReturn(null);
        $saved = null;
        $repository->shouldReceive('save')->andReturnUsing(static function (HomeCareRunDay $d) use (&$saved): void {
            $saved = $d;
        });

        (new RunCalendarService($repository, $this->subAreas()))->schedule('2026-11-02', 5, [13, 0, 13, 12, 11, 14]);

        Assert::same($saved?->getCrewWorkerIds(), [13, 12, 11]);
    }

    public function aDayWithNoCrewWrittenKeepsNoCrew(): void
    {
        $repository = $this->repository();
        $repository->shouldReceive('repoDatequery')->andReturn(null);
        $saved = null;
        $repository->shouldReceive('save')->andReturnUsing(static function (HomeCareRunDay $d) use (&$saved): void {
            $saved = $d;
        });

        (new RunCalendarService($repository, $this->subAreas()))->schedule('2026-11-02', 5, []);

        Assert::same($saved?->getCrewWorkerIds(), []);
    }

    public function aMonthIsTheRangeFromItsFirstDayToTheNextMonthsFirst(): void
    {
        $repository = $this->repository();
        $day = new HomeCareRunDay('2026-12-01', 3);
        $repository->shouldReceive('repoRangequery')->once()->with('2026-12-01', '2027-01-01')->andReturn([$day]);

        Assert::same((new RunCalendarService($repository, $this->subAreas()))->forMonth(2026, 12), [$day]);
    }

    public function clearingADeletesItAndClearingAnOpenDayDoesNothing(): void
    {
        $day = new HomeCareRunDay('2026-11-03', 3);
        $repository = $this->repository();
        $repository->shouldReceive('repoDatequery')->with('2026-11-03')->andReturn($day);
        $repository->shouldReceive('repoDatequery')->with('2026-11-04')->andReturn(null);
        $repository->shouldReceive('delete')->once()->with($day);
        $service = new RunCalendarService($repository, $this->subAreas());

        $service->clear('2026-11-03');
        $service->clear('2026-11-04');
    }

    public function theCrewForADateIsEmptyWhenThereIsNoRun(): void
    {
        $repository = $this->repository();
        $repository->shouldReceive('repoDatequery')->with('2026-11-02')->andReturn(new HomeCareRunDay('2026-11-02', 5, '13,12'));
        $repository->shouldReceive('repoDatequery')->with('2026-11-04')->andReturn(null);
        $service = new RunCalendarService($repository, $this->subAreas());

        Assert::same($service->crewFor('2026-11-02'), [13, 12]);
        Assert::same($service->crewFor('2026-11-04'), []);
    }

    public function theCrewIdsOfAStoredDayReadBackCleanlyEvenIfMessy(): void
    {
        $day = new HomeCareRunDay('2026-11-02', 5, ' 13, 12 ,,13,x,0');

        Assert::same($day->getCrewWorkerIds(), [13, 12]);
    }
}
