<?php

declare(strict_types=1);

namespace App\Invoice\UserInv;

use Cycle\ORM\Select;
use App\Infrastructure\Persistence\User\User;
use App\Infrastructure\Persistence\UserInv\UserInv;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<UserInv>
 */
final class UserInvRepository extends Select\Repository
{
    /**
     * @param Select<UserInv> $select
     *
     * @param EntityWriter $entityWriter
     */
    public function __construct(
        Select $select,
        private readonly EntityWriter $entityWriter
    ) {
        parent::__construct($select);
    }

    /**
     * Get userinvs  without filter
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
        return Sort::only(['user_id','name'])->withOrder(['user_id' => 'asc']);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|UserInv $userinv
     * @throws Throwable
     */
    public function save(array|UserInv $userinv): void
    {
        $this->entityWriter->write([$userinv]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|UserInv $userinv
     * @throws Throwable
     */
    public function delete(array|UserInv $userinv): void
    {
        $this->entityWriter->delete([$userinv]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['user_id','name'])
                ->withOrder(['user_id' => 'asc']),
        );
    }

    public function repoUserInvquery(int $id): ?UserInv
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    public function repoUserInvcount(int $id): int
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->count();
    }

    public function repoUserInvUserIdquery(int $user_id): ?UserInv
    {
        $query = $this->select()
                      ->where(['user_id' => $user_id]);
        return  $query->fetchOne() ?: null;
    }

    /** userinv.type: the first user (id 1) is the administrator. */
    public const int TYPE_ADMIN = 0;
    public const int TYPE_NOT_ADMIN = 1;

    /**
     * The extension row of a user who has just signed up. It is created inactive: the emailed link (or
     * an administrator) activates it later. One row per user (unique index on user_id), so a user who
     * already has a row gets that row back, untouched, instead of a failed insert.
     *
     * @throws Throwable
     */
    public function createInactiveFor(
        User $user,
        string $language,
        bool $consentPeriodicInvoice = false,
        bool $consentTelegramOutstanding = false,
    ): UserInv {
        $userId = $user->reqId();
        $existing = $this->repoUserInvUserIdquery($userId);
        if (null !== $existing) {
            return $existing;
        }
        $userInv = new UserInv();
        $userInv->setUserId($userId);
        $userInv->setType($userId === 1 ? self::TYPE_ADMIN : self::TYPE_NOT_ADMIN);
        $userInv->setActive(false);
        $userInv->setLanguage($language);
        $userInv->setConsentPeriodicInvoice($consentPeriodicInvoice);
        $userInv->setConsentTelegramOutstanding($consentTelegramOutstanding);
        $this->save($userInv);
        return $userInv;
    }

    /**
     * Every extension row linked to this Telegram chat. One chat can be linked to more than one account
     * (a household sharing a phone), and leaving the bot has to unlink all of them.
     *
     * @return list<UserInv>
     */
    public function findByTelegramChatId(string $chatId): array
    {
        if ($chatId === '') {
            return [];
        }
        /** @var list<UserInv> */
        return $this->select()->where(['telegram_chat_id' => $chatId])->fetchAll();
    }

    public function repoUserInvUserIdcount(int $user_id): int
    {
        return $this->select()
                      ->where(['user_id' => $user_id])
                      ->count();
    }

    /**
     * Get Userinv with filter active
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllWithActive(int $active): EntityReader
    {
        if ($active < 2) {
            $query = $this->select()
                   ->where(['active' => $active]);
            return $this->prepareDataReader($query);
        }
        return $this->findAllPreloaded();
    }

    /**
     * Get Userinv with filter all_clients
     *
     * @psalm-return EntityReader<array-key, array|object>
     */

    // Find users that have access to all clients
    public function findAllWithAllClients(): EntityReader
    {
        $query = $this->select()
                      ->where(['all_clients' => 1]);
        return $this->prepareDataReader($query);
    }

    /**
     * @return EntityReader<array-key, array|object>
     */
    public function filterUserInvs(string $login): EntityReader
    {
        $query = $this->select()
                      ->load('user')
                      ->where(['user.login' => $login]);
        return $this->prepareDataReader($query);
    }

    // Find users that have access to all clients
    public function countAllWithAllClients(): int
    {
        $query = $this->select()
                      ->where(['all_clients' => 1]);
        return $query->count();
    }
}
