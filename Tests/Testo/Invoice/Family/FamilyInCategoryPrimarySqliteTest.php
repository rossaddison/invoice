<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Family;

use App\Invoice\Family\FamilyRepository;
use Cycle\Database\Config\DatabaseConfig;
use Cycle\Database\Config\SQLite\MemoryConnectionConfig;
use Cycle\Database\Config\SQLiteDriverConfig;
use Cycle\Database\DatabaseManager;
use Testo\Assert;
use Testo\Test;

/**
 * "The streets of a category" is the condition the run import and the street order page share. A street counts when its
 * own category_primary_id says so or when its secondary category (an area) belongs to the category, because the streets
 * the import and the sign-up make carry only the secondary one. This runs the exact condition through Cycle's real SQL
 * compiler on SQLite. Virtual data only.
 */
#[Test]
final class FamilyInCategoryPrimarySqliteTest
{
    /**
     * @param list<int> $secondaryIds
     *
     * @return list<int> the family ids found
     */
    private function found(int $categoryPrimaryId, array $secondaryIds, int $areaId = 0): array
    {
        $databases = new DatabaseManager(new DatabaseConfig([
            'default' => 'default',
            'databases' => ['default' => ['connection' => 'sqlite']],
            'connections' => ['sqlite' => new SQLiteDriverConfig(connection: new MemoryConnectionConfig())],
        ]));
        $database = $databases->database();
        $database->execute('CREATE TABLE family (id INTEGER PRIMARY KEY, category_primary_id INTEGER NULL, category_secondary_id INTEGER NULL)');
        // 1: primary set, no area; 2: only an area of category 3 (as the import makes it); 3: another category's area;
        // 4: category 3 and its area; 5: no category at all
        $database->execute('INSERT INTO family (id, category_primary_id, category_secondary_id) VALUES '
            . '(1, 3, NULL), (2, NULL, 8), (3, NULL, 20), (4, 3, 9), (5, NULL, NULL)');

        $query = $database->select('id')->from('family')
            ->where(FamilyRepository::inCategoryPrimary($categoryPrimaryId, $secondaryIds))
            ->orderBy('id');
        // the family list filter adds the chosen area on top (FamilyRepository::findAllFiltered)
        if ($areaId > 0) {
            $query = $query->where(['category_secondary_id' => $areaId]);
        }

        return array_map('intval', array_column($query->fetchAll(), 'id'));
    }

    public function aStreetIsInTheCategoryByItsOwnCategoryOrByItsArea(): void
    {
        Assert::same($this->found(3, [8, 9]), [1, 2, 4]);
    }

    public function aCategoryWithNoAreasFindsOnlyTheStreetsThatNameIt(): void
    {
        Assert::same($this->found(3, []), [1, 4]);
    }

    public function anotherCategorysAreaIsNotIncluded(): void
    {
        Assert::false(in_array(3, $this->found(3, [8, 9]), true));
        Assert::false(in_array(5, $this->found(3, [8, 9]), true));
    }

    public function aChosenAreaNarrowsTheCategoryFurther(): void
    {
        Assert::same($this->found(3, [8, 9], 9), [4]);
        Assert::same($this->found(3, [8, 9], 8), [2]);
    }
}
