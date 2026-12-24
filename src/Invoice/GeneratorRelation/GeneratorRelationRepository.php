<?php

declare(strict_types=1);

namespace App\Invoice\GeneratorRelation;

use App\Infrastructure\Persistence\GentorRelation\GentorRelation;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<GentorRelation>
 */
final class GeneratorRelationRepository extends Select\Repository
{
    /**
     * @param Select<GentorRelation> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get generatorrelations without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select();
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function findRelations(int $id): EntityReader
    {
        $query = $this->select()->load('gentor')->where('gentor_id', $id);
        return $this->prepareDataReader($query);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|GentorRelation $generatorrelation
     * @throws Throwable
     */
    public function save(array|GentorRelation $generatorrelation): void
    {
        $this->entityWriter->write([$generatorrelation]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|GentorRelation $generatorrelation
     * @throws Throwable
     */
    public function delete(array|GentorRelation $generatorrelation): void
    {
        $this->entityWriter->delete([$generatorrelation]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['lowercasename','camelcasename','gentor_id'])
                ->withOrder(['gentor_id' => 'asc']),
        );
    }

    /**
     * @return GentorRelation|null
     *
     * @psalm-return GentorRelation|null
     */
    public function repoGeneratorRelationquery(int $id): ?GentorRelation
    {
        $query = $this
            ->select()
            ->load('gentor')
            ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $id
     * @return array
     */
    public function repoGeneratorquery(int $id): array
    {
        $query = $this
            ->select()
            ->where(['gentor_id' => $id]);
        return  $query->fetchAll();
    }

    /**
     * @param string $generatorrelation_lowercase_name
     * @return object|null
     */
    public function withLowercaseName(string $generatorrelation_lowercase_name): ?object
    {
        $query = $this
            ->select()
            ->where(['lowercasename' => $generatorrelation_lowercase_name]);
        return  $query->fetchOne() ?: null;
    }
}
