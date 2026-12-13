<?php

declare(strict_types=1);

namespace Tests\PHPUnit\Invoice\HomeCareSchedule;

use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use App\Infrastructure\Persistence\HomeCareRunDay\HomeCareRunDay;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\HomeCareSchedule\HomeCareRunDayRepositoryInterface;
use App\Invoice\HomeCareSchedule\RunCalendarService;
use App\Invoice\HomeCareSchedule\RunCodesAction;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;

/**
 * The scheduled days of a month with their run area's calendar code, for the Copy Invoice calendar.
 */
#[AllowMockObjectsWithoutExpectations]
final class RunCodesActionTest extends TestCase
{
    /** @var array<string, mixed>|null what the action asked the response factory to send */
    private ?array $sent = null;

    /**
     * @param list<HomeCareRunDay> $days
     * @param array<int, string|null> $codesByArea area id => code (null: the area has no code)
     */
    private function action(array $days, array $codesByArea, int $expectedAreaLookups): RunCodesAction
    {
        $dayRepository = $this->createStub(HomeCareRunDayRepositoryInterface::class);
        $dayRepository->method('repoRangequery')->willReturn($days);

        $areas = $this->createMock(CategoryPrimaryRepository::class);
        $areas->expects($this->exactly($expectedAreaLookups))->method('repoCategoryPrimaryQuery')->willReturnCallback(
            static function (int $id) use ($codesByArea): ?CategoryPrimary {
                if (!array_key_exists($id, $codesByArea)) {
                    return null;
                }
                $area = new CategoryPrimary('Area ' . $id);
                $area->setAbbreviatedNameCode($codesByArea[$id]);
                return $area;
            },
        );

        $factory = $this->createStub(DataResponseFactoryInterface::class);
        $factory->method('createResponse')->willReturnCallback(function (mixed $data): ResponseInterface {
            /** @var array<string, mixed> $data */
            $this->sent = $data;
            return (new Psr17Factory())->createResponse();
        });

        return new RunCodesAction(
            new RunCalendarService($dayRepository, $this->createStub(CategorySecondaryRepository::class)),
            $areas,
            $factory,
        );
    }

    private function request(string $year, string $month): \Psr\Http\Message\ServerRequestInterface
    {
        return (new Psr17Factory())->createServerRequest('GET', '/')->withQueryParams(['year' => $year, 'month' => $month]);
    }

    private function day(string $date, ?int $areaId): HomeCareRunDay
    {
        return new HomeCareRunDay($date, 5, '', null, $areaId);
    }

    public function testEachScheduledDayGetsItsAreasCodeAndAnAreaIsLookedUpOnce(): void
    {
        $action = $this->action(
            [$this->day('2026-12-02', 3), $this->day('2026-12-03', 3), $this->day('2026-12-04', 4)],
            [3 => 'NE', 4 => 'SW'],
            2,
        );

        $action($this->request('2026', '12'));

        $this->assertSame(['days' => ['2026-12-02' => 'NE', '2026-12-03' => 'NE', '2026-12-04' => 'SW']], $this->sent);
    }

    public function testADayWithoutAnAreaOrAnAreaWithoutACodeHasAnEmptyCode(): void
    {
        $action = $this->action(
            [$this->day('2026-12-02', null), $this->day('2026-12-03', 3), $this->day('2026-12-04', 9)],
            [3 => null],
            2,
        );

        $action($this->request('2026', '12'));

        $this->assertSame(['days' => ['2026-12-02' => '', '2026-12-03' => '', '2026-12-04' => '']], $this->sent);
    }

    public function testAMonthOrYearOutOfRangeAnswersWithNoDays(): void
    {
        $action = $this->action([$this->day('2026-12-02', 3)], [3 => 'NE'], 0);

        $action($this->request('2026', '13'));
        $this->assertSame(['days' => []], $this->sent);

        $action($this->request('1999', '12'));
        $this->assertSame(['days' => []], $this->sent);

        $action((new Psr17Factory())->createServerRequest('GET', '/'));
        $this->assertSame(['days' => []], $this->sent);
    }
}
