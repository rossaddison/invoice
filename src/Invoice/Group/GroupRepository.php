<?php

declare(strict_types=1);

namespace App\Invoice\Group;

use App\Infrastructure\Persistence\Group\Group;
use App\Invoice\Group\GroupException;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Group>
 */
final class GroupRepository extends Select\Repository
{
    /**
     * @param Select<Group> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get groups  without filter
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
     * @param array|Group $group
     * @throws Throwable
     */
    public function save(array|Group $group): void
    {
        $this->entityWriter->write([$group]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Group $group
     * @throws Throwable
     */
    public function delete(array|Group $group): void
    {
        $this->entityWriter->delete([$group]);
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
     * @param bool $set_next
     * @return mixed
     */
    public function generateNumber(int $id, bool $set_next = false): mixed
    {
        $group = $this->repoGroupquery($id);
        if ($group === null) {
            throw new GroupException(
                "Cannot generate invoice number: no Group found with id={$id}. "
                . 'Check that Settings → Invoice Group is configured and the group exists.'
            );
        }
        $my_result = $this->parseIdentifierFormat(
            (string) $group->getIdentifierFormat(),
            (int) $group->getNextId(),
            (int) $group->getLeftPad(),
        );
        if ($set_next) {
            $this->setNextNumber($id);
        }
        if (!empty($my_result)) {
            return $my_result;
        }
        return '';
    }

    /**
      * @param string $identifier_format
      * @param int $next_id
      * @param int $left_pad
      * @return string
      */
    private function parseIdentifierFormat(string $identifier_format = '', int $next_id = 1, int $left_pad = 1): string
    {
        $template_vars = [];
        if (preg_match_all('/{{{([^{|}]*)}}}/', $identifier_format, $template_vars) > 0) {
            foreach ($template_vars[1] as $var) {
                $replace = match ($var) {
                    'year' => date('Y'),
                    'yy' => date('y'),
                    'month' => date('m'),
                    'day' => date('d'),
                    'id' => str_pad((string) $next_id, $left_pad, '0', STR_PAD_LEFT),
                    default => '',
                };
                $identifier_format = str_replace('{{{' . $var . '}}}', $replace, $identifier_format);
            }
            return $identifier_format;
        }
        return '';
    }

    /**
     * @return Group|null
     *
     * @psalm-return Group|null
     */
    public function repoGroupquery(int $id): ?Group
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    public function repoGroupcount(int $id): int
    {
        return $this->select()
                      ->where(['id' => $id])
                      ->count();
    }

    public function repoCountAll(): int
    {
        return $this->select()
                      ->count();
    }

    public function repoCountByName(string $name): int
    {
        return $this->select()
                      ->where(['name' => $name])
                      ->count();
    }

    /**
     * @return Group|null
     *
     * @psalm-return Group|null
     */
    public function repoGroupByName(string $name): ?Group
    {
        return $this->select()
                      ->where(['name' => $name])
                      ->fetchOne() ?: null;
    }

    /**
     * @param $id
     * @psalm-suppress PossiblyUnusedReturnValue
     */
    public function setNextNumber(int $id): int
    {
        $result = $this->repoGroupquery($id) ?: null;
        if (null !== $result) {
            $current_id = $result->getNextId();
            $incremented_next_id = (int) $result->getNextId() + 1;
            $result->setNextId($incremented_next_id);
            $this->save($result);
            return (int) $current_id;
        }
        return 0;
    }

    public function optionsData(): array
    {
        $optionsData = [];
        $groups = $this->findAllPreloaded();
        /**
         * @var Group $group
         */
        foreach ($groups as $group) {
            $optionsData[$group->reqId()] = $group->getName();
        }
        return $optionsData;
    }
}
