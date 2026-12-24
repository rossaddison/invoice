<?php

declare(strict_types=1);

namespace App\Invoice\Upload;

use App\Infrastructure\Persistence\Upload\Upload;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Upload>
 */
final class UploadRepository extends Select\Repository
{
    /**
     * @param Select<Upload> $select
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
        'pdf' => 'application/pdf',
        'png' => 'image/png',
        'txt' => 'text/plain',
        'xml' => 'application/xml',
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
     * Get uploads  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('client');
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
     * @param array|Upload $upload
     * @throws Throwable
     */
    public function save(array|Upload $upload): void
    {
        $this->entityWriter->write([$upload]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Upload $upload
     * @throws Throwable
     */
    public function delete(array|Upload $upload): void
    {
        $this->entityWriter->delete([$upload]);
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
     * @return Upload|null
     */
    public function repoUploadquery(int $id): ?Upload
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Get uploads
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoUploadUrlClientquery(string $url_key, int $client_id): EntityReader
    {
        $query = $this->select()
                      ->where(['url_key' => $url_key])
                      ->andWhere(['client_id' => $client_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param string $url_key
     * @param int $client_id
     * @return int
     */
    public function repoCount(string $url_key, int $client_id): int
    {
        $query = $this->select()
                      ->where(['url_key' => $url_key])
                      ->andWhere(['client_id' => $client_id]);
        return $query->count();
    }
}
