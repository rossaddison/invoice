<?php

declare(strict_types=1);

namespace App\Invoice\UserClient;

use App\Infrastructure\Persistence\UserClient\UserClient;
use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\UserInv\UserInv;
use App\Invoice\UserClient\UserClientService as UCS;
use App\Invoice\UserInv\UserInvRepository as UIR;
use App\Invoice\Client\ClientRepository as CR;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\FormModel\FormHydrator;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<UserClient>
 */
final class UserClientRepository extends Select\Repository
{
    /**
     * @param Select<UserClient> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get userclients  without filter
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
     * @param array|UserClient $userclient
     * @throws Throwable
     */
    public function save(array|UserClient $userclient): void
    {
        $this->entityWriter->write([$userclient]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param UserClient $userclient
     * @throws Throwable
     */
    public function delete(UserClient $userclient): void
    {
        $this->entityWriter->delete([$userclient]);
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
     * @return UserClient|null
     *
     * @psalm-return UserClient|null
     */
    public function repoUserClientquery(int $id): ?UserClient
    {
        $query = $this->select()
                      ->load('user')
                      ->load('client')
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $client_id
     * @return UserClient|null
     */
    public function repoUserquery(int $client_id): ?UserClient
    {
        $query = $this->select()
                      ->where(['client_id' => $client_id]);
        return $query->fetchOne() ?: null;
    }

    /**
     * Get clients  with filter user_id
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoClientquery(int $user_id): EntityReader
    {
        $query = $this->select()
                      ->load('client')
                      ->where(['user_id' => $user_id]);
        return $this->prepareDataReader($query);
    }

    public function repoClientCountquery(int $user_id): int
    {
        $query = $this->select()
                      ->where(['user_id' => $user_id]);
        return $query->count();
    }

    public function repoUserClientqueryCount(int $user_id, int $client_id): int
    {
        $query = $this->select()
                      ->where(['user_id' => $user_id])
                      ->andWhere(['client_id' => $client_id]);
        return $query->count();
    }

    public function repoUserqueryCount(int $client_id): int
    {
        $query = $this->select()
                      ->where(['client_id' => $client_id]);
        return $query->count();
    }

    /**
     * Get a list of clients that have user accounts associated with their client_id
     */
    public function getClientsWithUserAccounts(): array
    {
        $client_ids = [];
        /**
         * @var UserClient $user_client
         */
        foreach ($this->findAllPreloaded() as $user_client) {
            $client_id = $user_client->reqClientId();
            if (!in_array($client_id, $client_ids, true)) {
                $client_ids[] = $client_id;
            }
        }
        return $client_ids;
    }

    /**
     * @param int $user_id
     * @return array
     */
    public function getAssignedToUser(int $user_id): array
    {
        // Get all clients assigned to this user
        $count_user_clients = $this->repoClientCountquery($user_id);
        $assigned_client_ids = [];
        if ($count_user_clients > 0) {
            $user_clients = $this->repoClientquery($user_id);
            /** @var UserClient $user_client */
            foreach ($user_clients as $user_client) {
                // Include Non-active clients as well since these might be reactivated later
                $assigned_client_ids[] = $user_client->reqClientId();
            }
        }
        return $assigned_client_ids;
    }

    /**
      * @param int $user_id
      * @param CR $cR
      *
      * @return (int|null)[]
      *
      * @psalm-return array<int<0, max>, int|null>
      */
    public function getNotAssignedToUser(int $user_id, CR $cR): array
    {
        // Get an array of client ids that have been assigned to this user
        $assigned_client_ids = $this->getAssignedToUser($user_id);

        // Get all existing clients including non-active ones
        $all_clients = $cR->findAllPreloaded();
        $every_client_ids = [];
        /** @var Client $client */
        foreach ($all_clients as $client) {
            $client_id = $client->reqId();
            // Exclude clients, that already have user accounts, from the dropdown box
            // if the client id does not appear in the user client table as a client
            // => this client has not been already assigned therefore it can be made available
            if ($this->repoUserquerycount($client_id) <= 0) {
                $every_client_ids[] = $client_id;
            }
        }

        // Create unassigned client list for dropdown
        return array_diff($every_client_ids, $assigned_client_ids);
    }

    /**
     * @param CR $cR
     *
     * @return (int|null)[]
     *
     * @psalm-return array<int<0, max>, int|null>
     */
    public function getNotAssignedToAnyUser(CR $cR): array
    {
        // Get all existing clients including non-active ones
        $all_clients = $cR->findAllPreloaded();
        $unassigned_client_ids = [];
        /** @var Client $client */
        foreach ($all_clients as $client) {
            $client_id = $client->reqId();
            // Exclude clients, that already have user accounts, from the dropdown box
            // if the client id does not appear in the user client table as a client
            // => this client has not been already assigned therefore it can be made available
            if ($this->repoUserquerycount($client_id) <= 0) {
                $unassigned_client_ids[] = $client_id;
            }
        }
        return $unassigned_client_ids;
    }

    /**
     * @param UIR $uiR
     * @param CR $cR
     * @param UCS $ucS
     * @param FormHydrator $formHydrator
     */
    public function resetUsersAllClients(UIR $uiR, CR $cR, UCS $ucS, FormHydrator $formHydrator): void
    {
        // Users that have their all_clients setting active
        if ($uiR->countAllWithAllClients() > 0) {
            $users = $uiR->findAllWithAllClients();
            /** @var UserInv $user */
            foreach ($users as $user) {
                $user_id = $user->reqUserId();
                $available_client_ids = $this->getNotAssignedToUser($user_id, $cR);
                $this->assignToUserClient($available_client_ids, $user_id, $formHydrator, $ucS);
            }
        }
    }

    /**
     * @param array $availableClientIds
     * @param int $userId
     * @param FormHydrator $formHydrator
     * @param UCS $ucS
     */
    public function assignToUserClient(
        array $availableClientIds,
        int $userId,
        FormHydrator $formHydrator,
        UCS $ucS
    ): void {
        /**
         * @var int $clientId
         */
        foreach ($availableClientIds as $clientId) {
            $userClient = [
                'user_id' => $userId,
                'client_id' => $clientId,
            ];

            $model = new UserClient();
            $form = new UserClientForm();

            if ($formHydrator->populateAndValidate($form, $userClient)) {
                $ucS->saveUserClient($model, $userClient);
            }
        }
    }

    /**
     * @param int $user_id
     */
    public function unassignToUserClient(int $user_id): void
    {
        $user_clients = $this->repoClientquery($user_id);
        /** @var UserClient $user_client */
        foreach ($user_clients as $user_client) {
            $this->delete($user_client);
        }
    }
}
