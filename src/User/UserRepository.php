<?php

declare(strict_types=1);

namespace App\User;

use App\Infrastructure\Persistence\User\User;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<User>
 */
final class UserRepository extends Select\Repository
{
    /**
     * @param EntityWriter $entityWriter
     * @param Select<User> $select
     */
    public function __construct(private EntityWriter $entityWriter, Select $select)
    {
        $this->entityWriter = $entityWriter;
        parent::__construct($select);
    }

    /**
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function getReader(): EntityReader
    {
        return (new EntityReader($this->select()))->withSort($this->getSort());
    }

    private function getSort(): Sort
    {
        return Sort::only(['id', 'login'])->withOrder(['id' => 'asc']);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id', 'login'])
                ->withOrder([
                    'id' => 'desc',
                    'login' => 'desc',
                ]),
        );
    }

    /**
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select();
        return $this->prepareDataReader($query);
    }

    /**
     * @param string $email
     *
     * @return User|null
     * @psalm-return User|null
     */
    public function findByEmail(string $email): ?User
    {
        return $this->findBy('email', $email);
    }

    /**
     * $id has been checked for persistence => cannot be null
     * @param int $id
     *
     * @return User
     * @psalm-return User
     */
    public function findById(int $id): User
    {
        $user = $this->findByPK($id);
        if (null === $user) {
            throw new \LogicException('User ' . $id . ' not found.');
        }
        return $user;
    }

    /**
     * @param string $login
     *
     * @return User|null
     * @psalm-return User|null
     */
    public function findByLogin(string $login): ?User
    {
        return $this->findBy('login', $login);
    }

    /**
     * @param string $login
     * @return User|null
     * @psalm-return User|null
     */
    public function findByLoginWithAuthIdentity(string $login): ?User
    {
        return $this
            ->select()
            ->where(['login' => $login])
            ->load('identity')
            ->fetchOne();
    }

    /**
     * @throws Throwable
     */
    public function save(User $user): void
    {
        $this->entityWriter->write([$user]);
    }

    /**
     * @param string $field
     * @param string $value
     * @return User|null
     * @psalm-return User|null
     */
    private function findBy(string $field, string $value): ?User
    {
        return $this->findOne([$field => $value]);
    }

    /**
    * @return int
    */
    public function repoCount(): int
    {
        return $this->select()
                      ->count();
    }
}
