<?php

declare(strict_types=1);

namespace App\Invoice\Task;

use App\Infrastructure\Persistence\Task\Task;
use Cycle\ORM\Select;
use Throwable;
use Cycle\Database\Injection\Parameter;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;
use Yiisoft\Translator\TranslatorInterface as Translator;

/**
 * @extends Select\Repository<Task>
 */
final class TaskRepository extends Select\Repository
{
    /**
    * @param Select<Task> $select
    * @param EntityWriter $entityWriter
    */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter, private readonly Translator $translator)
    {
        parent::__construct($select);
    }

    /**
     * Get tasks  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()->load('tax_rate');
        return $this->prepareDataReader($query);
    }

    /**
     * Get tasks with non-zero prices for invoice/quote selection
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloadedWithPrice(): EntityReader
    {
        $query = $this->select()
            ->load('tax_rate')
            ->load('project')
            ->where(['price' => ['>' => 0]]);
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
     * @param array|Task $task
     * @throws Throwable
     */
    public function save(array|Task $task): void
    {
        $this->entityWriter->write([$task]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Task $task
     * @throws Throwable
     */
    public function delete(array|Task $task): void
    {
        $this->entityWriter->delete([$task]);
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
     * @return Task|null
     *
     * @psalm-return Task|null
     */
    public function repoTaskquery(int $id): ?Task
    {
        $query = $this->select()->load('tax_rate')
                                ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Get tasks  with filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoTaskStatusquery(int $status): EntityReader
    {
        $query = $this->select()->load('tax_rate')
                                ->load('project')
                                ->where(['status' => $status]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param array $task_ids
     * @return EntityReader<array-key, array|object>
     */
    public function findinTasks(array $task_ids): EntityReader
    {
        $query = $this->select()
                      ->where(['id' => ['in' => new Parameter($task_ids)]]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $task_id
     * @return int
     */
    public function repoCount(int $task_id): int
    {
        return $this->select()
                      ->where(['id' => $task_id])
                      ->count();
    }

    /**
     * @param Translator $translator
     * @return array
     */
    public function getTaskStatuses(Translator $translator): array
    {
        return [
            '1' => [
                'label' => $translator->translate('not.started'),
                'class' => 'secondary',
            ],
            '2' => [
                'label' => $translator->translate('in.progress'),
                'class' => 'warning',
            ],
            '3' => [
                'label' => $translator->translate('complete'),
                'class' => 'success',
            ],
            '4' => [
                'label' => $translator->translate('invoiced'),
                'class' => 'primary',
            ],
        ];
    }

    /**
     * @param string $key
     * @return string
     */
    public function getSpecificStatusArrayLabel(string $key): string
    {
        /** @var array<array-key, array{label: string}> $statuses_array */
        $statuses_array = $this->getTaskStatuses($this->translator);
        return $statuses_array[$key]['label'];
    }

    /**
     * @param int $status
     * @return string
     */
    public function getSpecificStatusArrayClass(int $status): string
    {
        /** @var array<array-key, array{class: string}> $statuses_array */
        $statuses_array = $this->getTaskStatuses($this->translator);
        return $statuses_array[$status]['class'];
    }
}
