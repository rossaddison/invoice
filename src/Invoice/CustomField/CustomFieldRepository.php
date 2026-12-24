<?php

declare(strict_types=1);

namespace App\Invoice\CustomField;

use App\Infrastructure\Persistence\CustomField\CustomField;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<CustomField>
 */
final class CustomFieldRepository extends Select\Repository
{
    /**
     * @param Select<CustomField> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get customfields  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select();
        return $this->prepareDataReader($query);
    }

    /**
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function getReader(): EntityReader
    {
        return (new EntityReader($this->select()))
            ->withSort($this->getSort());
    }

    private function getSort(): Sort
    {
        return Sort::only(['id'])->withOrder(['id' => 'asc']);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|CustomField $customfield
     * @throws Throwable
     */
    public function save(array|CustomField $customfield): void
    {
        $this->entityWriter->write([$customfield]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|CustomField $customfield
     * @throws Throwable
     */
    public function delete(array|CustomField $customfield): void
    {
        $this->entityWriter->delete([$customfield]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id'])
                ->withOrder(['id' => 'asc']),
        );
    }

    /**
     * @param int $id
     * @return CustomField|null
     */
    public function repoCustomFieldquery(int $id): ?CustomField
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Get customfields  with table filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */

    // Retrieve all custom fields built for the entity/tabel eg. quote_custom
    public function repoTablequery(string $table): EntityReader
    {
        $query = $this->select()
                      ->where(['table' => $table]);
        return $this->prepareDataReader($query);
    }

    public function repoTableCountquery(string $table): int
    {
        return $this->select()
                      ->where(['table' => $table])
                      ->count();
    }

    public function repoTableAndLabelCountquery(string $table, string $label): int
    {
        return $this->select()
                      ->where(['table' => $table])
                      ->andWhere(['label' => $label])
                      ->count();
    }
}
