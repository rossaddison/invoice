<?php

declare(strict_types=1);

namespace App\Invoice\Client;

use Cycle\ORM\Select;
use App\Infrastructure\Persistence\Client\Client;
use App\Invoice\Client\Trait\ClientRepositoryFilterTrait;
use App\Invoice\UserClient\UserClientRepository;
use Cycle\Database\Injection\Parameter;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<Client>
 */
final class ClientRepository extends Select\Repository implements ClientRepositoryInterface
{
    use ClientRepositoryFilterTrait;

    /**
     * @param Select<Client> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * @return int
     */
    public function count(): int
    {
        return $this->select()
                      ->count();
    }

    /**
     * Get Client with filter active
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllWithActive(int $active): EntityReader
    {
        if ($active < 2) {
            $query = $this->select()
                   ->where(['client_active' => $active]);
            return $this->prepareDataReader($query);
        }
        return $this->findAllPreloaded();
    }

    /**
     * Get clients  without filter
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
        return Sort::only(['id'])->withOrder(['id' => 'desc']);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Client $client
     * @psalm-param Client $client
     * @throws Throwable
     */
    public function save(array|Client $client): void
    {
        $this->entityWriter->write([$client]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Client $client
     * @throws Throwable
     */
    public function delete(array|Client $client): void
    {
        $this->entityWriter->delete([$client]);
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

    public function repoClientCount(int $id): int
    {
        return $this->select()
                      ->where(['id' => $id])
                      ->count();
    }

    /**
     * Every client record carrying this Telegram chat id, typed in by an administrator.
     *
     * @return list<Client>
     */
    public function findByTelegramChatId(string $chatId): array
    {
        if ($chatId === '') {
            return [];
        }
        /** @var list<Client> */
        return $this->select()->where(['client_telegram_chat_id' => $chatId])->fetchAll();
    }

    /**
     * @return Client|null
     *
     * @psalm-return Client|null
     */
    #[\Override]
    public function repoClientqueryOrig(int $id): ?Client
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @return Client
     *
     * @psalm-return Client
     */
    public function repoClientquery(int $id): Client
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        $client = $query->fetchOne();
        if (null === $client) {
            throw new \LogicException('Client ' . $id . ' not found.');
        }
        return $client;
    }

    /**
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoUserClient(array $available_client_id_list): EntityReader
    {
        $query = $this
        ->select()
        ->where(['id' => ['in' => new Parameter($available_client_id_list)]]);
        return $this->prepareDataReader($query);
    }

    /**
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoActivequery(bool $client_active): EntityReader
    {
        $query = $this->select()->where(['client_active' => $client_active]);
        return $this->prepareDataReader($query);
    }

    /**
     * @return Client|null
     *
     * @psalm-return Client|null
     */
    public function withName(string $client_name): ?Client
    {
        $query = $this
            ->select()
            ->where(['client_name' => $client_name]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Lookup used by the external `/api/orders` endpoint
     * (`App\Api\OrderService`) to find an existing Client for a repeat
     * webshop customer by the email they checked out with, rather than
     * creating a duplicate Client per order.
     */
    public function findByEmail(string $email): ?Client
    {
        // an empty email is "no email": it must not match clients without one
        if ('' === trim($email)) {
            return null;
        }
        $query = $this
            ->select()
            ->where(['client_email' => $email]);
        return $query->fetchOne() ?: null;
    }

    /**
     * The client who already has this first name and surname, if any. Names are compared after trimming; upper or
     * lower case is ignored only if the column collation is case-insensitive (the MySQL default is).
     *
     * @param int|null $exceptId a client to leave out, so a client is not a duplicate of itself
     */
    public function findByFullName(string $name, string $surname, ?int $exceptId = null): ?Client
    {
        $query = $this
            ->select()
            ->where(['client_name' => trim($name), 'client_surname' => trim($surname)]);
        if (null !== $exceptId) {
            $query = $query->where('id', '!=', $exceptId);
        }
        return $query->fetchOne() ?: null;
    }

    /**
     * Lookup for the public home-care scan endpoint: resolves a client
     * from their printed QR token. Only active clients are eligible.
     *
     * @return Client|null
     *
     * @psalm-return Client|null
     */
    public function repoClientByQrTokenquery(string $token): ?Client
    {
        $query = $this
            ->select()
            ->where(['client_qr_token' => $token])
            ->where(['client_active' => true]);
        return $query->fetchOne() ?: null;
    }

    public function optionsData(UserClientRepository $ucR): array
    {
        $clientIds = $ucR->getClientsWithUserAccounts();
        if ($clientIds === []) {
            return [];
        }
        /** @var iterable<Client> $clients */
        $clients = $this->repoUserClient($clientIds);

        // clients that share a name are told apart in the label (see ClientOptionLabels)
        return ClientOptionLabels::for($clients);
    }
}
