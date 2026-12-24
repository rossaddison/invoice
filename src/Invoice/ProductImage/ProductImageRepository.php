<?php

declare(strict_types=1);

namespace App\Invoice\ProductImage;

use App\Infrastructure\Persistence\ProductImage\ProductImage;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<ProductImage>
 */
final class ProductImageRepository extends Select\Repository
{
    /**
     * @param Select<ProductImage> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    public string $ctype_default = 'application/octet-stream';

    public array $content_types = [
        'gif' => 'image/gif',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'bmp' => 'image/bmp',
        'tiff' => 'image/tiff',
    ];

    /**
     * @return array
     */
    public function getContentTypes(): array
    {
        return $this->content_types;
    }

    /**
     * @return string
     */
    public function getContentTypeDefaultOctetStream(): string
    {
        return $this->ctype_default;
    }

    /**
     * Get productimages  without filter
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
     * @param array|ProductImage $productimage
     * @throws Throwable
     */
    public function save(array|ProductImage $productimage): void
    {
        $this->entityWriter->write([$productimage]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|ProductImage $productimage
     * @throws Throwable
     */
    public function delete(array|ProductImage $productimage): void
    {
        $this->entityWriter->delete([$productimage]);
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
     * @return ProductImage|null
     */
    public function repoProductImagequery(int $id): ?ProductImage
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Get productimages
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoProductImageProductquery(int $product_id): EntityReader
    {
        $query = $this->select()
                      ->andWhere(['product_id' => $product_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $product_id
     * @return int
     */
    public function repoCount(int $product_id): int
    {
        $query = $this->select()
                      ->andWhere(['product_id' => $product_id]);
        return $query->count();
    }
}
