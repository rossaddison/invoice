<?php

declare(strict_types=1);

namespace App\Invoice\Project;

use App\Infrastructure\Persistence\Project\Project;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Project>
 */
final class ProjectRepository extends Select\Repository
{
    /**
     * @param Select<Project> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get projects  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()->load('client');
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
     * @param array|Project $project
     * @throws Throwable
     */
    public function save(array|Project $project): void
    {
        $this->entityWriter->write([$project]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Project $project
     * @throws Throwable
     */
    public function delete(array|Project $project): void
    {
        $this->entityWriter->delete([$project]);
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
     * @return Project|null
     *
     * @psalm-return Project|null
     */
    public function repoProjectquery(int $id): ?Project
    {
        $query = $this->select()->load('client')->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $project_id
     * @return int
     */
    public function count(int $project_id): int
    {
        return $this->select()
                      ->where(['id' => $project_id])
                      ->count();
    }

    /**
     * @return array
     */
    public function optionsDataProjects(): array
    {
        $optionsDataProjects = [];
        /**
         * @var Project $project
         */
        foreach ($this->findAllPreloaded() as $project) {
            $optionsDataProjects[$project->reqId()] = $project->getName();
        }
        return $optionsDataProjects;
    }
}
