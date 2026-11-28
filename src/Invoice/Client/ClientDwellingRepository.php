<?php

declare(strict_types=1);

namespace App\Invoice\Client;

use App\Infrastructure\Persistence\Client\Client;
use Cycle\ORM\Select;

/**
 * Client-Dwelling relationship query, split out of ClientRepository purely to keep that class under
 * SonarQube's php:S1448 method-count ceiling (20 methods) — the same reasoning already documented for
 * MolliePaymentController/PaystackPaymentController splitting out of PaymentInformationController. Not
 * Client's Cycle-ORM-designated repository (that's still ClientRepository, per Client's own
 * #[Entity(repository: ...)] attribute) — wired explicitly in config/common/di/cycle.php, following the
 * same explicit-Select pattern already used for CycleOrmAs4MessageRepository.
 *
 * @template TEntity of Client
 * @extends Select\Repository<TEntity>
 */
final class ClientDwellingRepository extends Select\Repository
{
    /**
     * Every dwelling_id currently claimed by a Client — the "already occupied" side of the worker
     * canvassing dropdown's unclaimed-Dwelling anti-join, composed at the service layer
     * ({@see \App\Invoice\Dwelling\DwellingService::repoUnclaimedDwellings()}).
     *
     * @return list<int>
     */
    public function repoClaimedDwellingIds(): array
    {
        $query = $this->select()
            ->where(['dwelling_id' => ['!=' => null]]);
        $ids = [];
        /** @var Client $client */
        foreach ($query->fetchAll() as $client) {
            $dwellingId = $client->getDwellingId();
            if ($dwellingId !== null) {
                $ids[] = $dwellingId;
            }
        }
        return $ids;
    }

    /**
     * Every Client that holds no Dwelling yet: the clients a generated dwelling can be linked to.
     *
     * @return list<Client>
     */
    public function repoClientsWithoutDwelling(): array
    {
        $clients = [];
        /** @var Client $client */
        foreach ($this->select()->where(['dwelling_id' => null])->fetchAll() as $client) {
            $clients[] = $client;
        }
        return $clients;
    }

    /**
     * Every Client that holds the Dwelling. One is the rule; more than one is data that needs staff.
     *
     * @return list<Client>
     */
    public function repoClientsByDwelling(int $dwellingId): array
    {
        $clients = [];
        /** @var Client $client */
        foreach ($this->select()->where(['dwelling_id' => $dwellingId])->fetchAll() as $client) {
            $clients[] = $client;
        }
        return $clients;
    }

    /**
     * Whether a Client other than $clientId (null = a brand-new Client) already occupies the Dwelling.
     */
    public function isClaimedByAnother(int $dwellingId, ?int $clientId): bool
    {
        /** @var Client $client */
        foreach ($this->select()->where(['dwelling_id' => $dwellingId])->fetchAll() as $client) {
            if (!$client->hasIdentity() || $client->reqId() !== $clientId) {
                return true;
            }
        }
        return false;
    }
}
