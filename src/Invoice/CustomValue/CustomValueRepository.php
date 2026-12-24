<?php

declare(strict_types=1);

namespace App\Invoice\CustomValue;

use App\Infrastructure\Persistence\CustomValue\CustomValue;
use App\Infrastructure\Persistence\CustomField\CustomField;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<CustomValue>
 */
final class CustomValueRepository extends Select\Repository
{
    /**
     * @param Select<CustomValue> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get customvalues  without filter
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
     * @param array|CustomValue $customvalue
     */
    public function save(array|CustomValue $customvalue): void
    {
        $this->entityWriter->write([$customvalue]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|CustomValue $customvalue
     * @throws Throwable
     */
    public function delete(array|CustomValue $customvalue): void
    {
        $this->entityWriter->delete([$customvalue]);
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
     * @return CustomValue|null
     */
    public function repoCustomValuequery(int $id): ?CustomValue
    {
        $query = $this->select()->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    public function repoCustomValueDropDown(int $id, int $customFieldId): ?CustomValue
    {
        $query = $this->select()
                      ->where(['id' => $id])
                      ->andWhere(['custom_field_id' => $customFieldId]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $id
     * @return int
     */
    public function repoCount(int $id): int
    {
        return $this->select()
                      ->where(['id' => $id])
                      ->count();
    }

    /**
     * Get customvalues  with filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoCustomFieldquery(int $custom_field_id): EntityReader
    {
        $query = $this->select()->where(['custom_field_id' => $custom_field_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $custom_field_id
     * @return int
     */
    public function repoCustomFieldqueryCount(int $custom_field_id): int
    {
        return $this->select()
                      ->where(['custom_field_id' => $custom_field_id])
                      ->count();
    }

    /**
     * Purpose: Attach hard coded custom field values to custom field
     * @param EntityReader<array-key, array|object> $custom_fields
     * @return array
     */
    public function fixCfValueToCf(EntityReader $custom_fields): array
    {
        $custom_values = [];
        /** @var CustomField $custom_field */
        foreach ($custom_fields as $custom_field) {
            if (in_array(
                $custom_field->getType(),
                ['SINGLE-CHOICE','MULTIPLE-CHOICE','RADIOLIST-CHOICE'], true
            )) {
                // build the $custom_values array with the eg. dropdown values for the field
                // whether it be a multiple-choice field or a single-choice field
                $custom_values[$custom_field->reqId()] =
                        $this->repoCustomFieldquery($custom_field->reqId());
            }
        }
        return $custom_values;
    }
}
