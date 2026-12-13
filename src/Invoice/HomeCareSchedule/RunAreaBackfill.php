<?php

declare(strict_types=1);

namespace App\Invoice\HomeCareSchedule;

use App\Invoice\CategorySecondary\CategorySecondaryRepository;

/**
 * Gives every scheduled day that has no run area yet its category_primary_id, taken from the category_primary its
 * sub-area (category_secondary) belongs to. Idempotent: a day that already has an area is not looked at again, so it
 * is safe to run more than once. A day whose sub-area no longer exists, or has no area, is left as it is and counted.
 */
final readonly class RunAreaBackfill
{
    public function __construct(
        private HomeCareRunDayRepositoryInterface $runDays,
        private CategorySecondaryRepository $categorySecondaries,
    ) {
    }

    /**
     * @return array{filled: int, orphaned: int} the days given an area, and the days whose sub-area was not found
     */
    public function run(): array
    {
        $filled = 0;
        $orphaned = 0;
        foreach ($this->runDays->repoWithoutAreaquery() as $day) {
            $subArea = $this->categorySecondaries->repoCategorySecondaryQuery($day->getCategorySecondaryId());
            $areaId = $subArea?->getCategoryPrimaryId();
            if (null === $areaId) {
                $orphaned++;
                continue;
            }
            $day->setCategoryPrimaryId($areaId);
            $this->runDays->save($day);
            $filled++;
        }

        return ['filled' => $filled, 'orphaned' => $orphaned];
    }
}
