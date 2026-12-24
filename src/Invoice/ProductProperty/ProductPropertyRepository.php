<?php

declare(strict_types=1);

namespace App\Invoice\ProductProperty;

use App\Infrastructure\Persistence\ProductProperty\ProductProperty;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<ProductProperty>
 */
final class ProductPropertyRepository extends Select\Repository
{
    /**
     * @param Select<ProductProperty> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get productpropertys  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('product');
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $product_id
     * @return EntityReader<array-key, array|object>
     */
    public function findAllProduct(int $product_id): EntityReader
    {
        $query = $this->select()
                      ->where(['product_id' => $product_id]);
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

    /**
     * @return Sort
     */
    private function getSort(): Sort
    {
        return Sort::only(['id'])->withOrder(['id' => 'asc']);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|ProductProperty $productproperty
     * @psalm-param ProductProperty $productproperty
     * @throws Throwable
     */
    public function save(array|ProductProperty $productproperty): void
    {
        $this->entityWriter->write([$productproperty]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|ProductProperty $productproperty

     * @throws Throwable
     */
    public function delete(array|ProductProperty $productproperty): void
    {
        $this->entityWriter->delete([$productproperty]);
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
     * @psalm-return ProductProperty|null
     * @return ProductProperty|null
     */
    public function repoProductPropertyLoadedquery(int $id): ?ProductProperty
    {
        $query = $this->select()
                      ->load('product')
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $id
     * @return int
     */
    public function repoCount(int $id): int
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return $query->count();
    }
}
