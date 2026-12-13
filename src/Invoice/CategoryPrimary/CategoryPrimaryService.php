<?php

declare(strict_types=1);

namespace App\Invoice\CategoryPrimary;

use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use App\Invoice\HomeCareSchedule\UkPostcode;

final readonly class CategoryPrimaryService
{
    public function __construct(private CategoryPrimaryRepository $repository)
    {
    }

    public function saveCategoryPrimary(CategoryPrimary $model, array $array): void
    {
        isset($array['name']) ? $model->setName((string) $array['name']) : '';
        if (array_key_exists('postcode', $array)) {
            // stored in the one canonical form; blank (or not a postcode) clears it
            $model->setPostcode(UkPostcode::normalise((string) $array['postcode']));
        }
        if (array_key_exists('abbreviated_name_code', $array)) {
            $model->setAbbreviatedNameCode(self::normaliseCode((string) $array['abbreviated_name_code']));
        }

        $this->repository->save($model);
    }

    public function deleteCategoryPrimary(CategoryPrimary $model): void
    {
        $this->repository->delete($model);
    }

    /**
     * The area's calendar code in its one form: two upper-case letters, or null when blank or not two letters.
     */
    public static function normaliseCode(string $text): ?string
    {
        $code = strtoupper(trim($text));

        return 1 === preg_match('/^[A-Z]{2}$/', $code) ? $code : null;
    }
}
