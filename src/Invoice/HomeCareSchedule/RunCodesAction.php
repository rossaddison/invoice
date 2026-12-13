<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareSchedule;

use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Yiisoft\DataResponse\ResponseFactory\DataResponseFactoryInterface;

/**
 * The scheduled run days of one month with their run area's two-letter
 * calendar code, as JSON, for the Copy Invoice calendar (see
 * typescript/multi-date-picker.ts). Display only: it changes nothing and the
 * calendar does not restrict which days can be chosen.
 *
 * Shape: `{"days": {"2026-12-02": "NE", "2026-12-03": ""}}`. The code is
 * empty when the day has no area yet or the area has no code.
 */
final readonly class RunCodesAction
{
    public function __construct(
        private RunCalendarService $calendar,
        private CategoryPrimaryRepository $areas,
        private DataResponseFactoryInterface $factory,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $query = $request->getQueryParams();
        $year = (int) ($query['year'] ?? 0);
        $month = (int) ($query['month'] ?? 0);
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            return $this->factory->createResponse(['days' => []]);
        }

        /** @var array<int, string> $codes area id => code, once per area */
        $codes = [];
        $days = [];
        foreach ($this->calendar->forMonth($year, $month) as $day) {
            $areaId = $day->getCategoryPrimaryId();
            if (null === $areaId) {
                $days[$day->getRunDate()] = '';
                continue;
            }
            if (!isset($codes[$areaId])) {
                $area = $this->areas->repoCategoryPrimaryQuery($areaId);
                $codes[$areaId] = $area?->getAbbreviatedNameCode() ?? '';
            }
            $days[$day->getRunDate()] = $codes[$areaId];
        }

        return $this->factory->createResponse(['days' => $days]);
    }
}
