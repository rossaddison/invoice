<?php

declare(strict_types=1);

namespace App\Invoice\Dwelling;

use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Client\ClientRepository;

/**
 * Links generated dwellings to clients: Client::dwelling_id. One dwelling per client and one client per dwelling, so a
 * pair is refused when the client already holds a dwelling, when another client holds the dwelling, or when the same
 * client was chosen for two dwellings in the one submit (the first row wins). A refused pair never stops the others.
 */
final readonly class DwellingClientLinker
{
    public function __construct(
        private DwellingRepository $dwellings,
        private ClientRepository $clients,
        private ClientDwellingRepository $held,
    ) {
    }

    /**
     * @param array<int, int> $clientByDwelling dwelling id => chosen client id; a zero or less means "no client"
     */
    public function link(array $clientByDwelling): DwellingLinkResult
    {
        $linked = [];
        $refused = [];
        $usedClients = [];
        foreach ($clientByDwelling as $dwellingId => $clientId) {
            if ($clientId <= 0) {
                continue;
            }
            $reason = $this->refusal($dwellingId, $clientId, $usedClients);
            if (null !== $reason) {
                $refused[$dwellingId] = $reason;
                continue;
            }
            $client = $this->clients->repoClientqueryOrig($clientId);
            if (null === $client) {
                $refused[$dwellingId] = DwellingLinkResult::NOT_FOUND;
                continue;
            }
            $client->setDwellingId($dwellingId);
            $this->clients->save($client);
            $usedClients[$clientId] = true;
            $linked[$dwellingId] = $clientId;
        }

        return new DwellingLinkResult($linked, $refused);
    }

    /**
     * @param array<int, true> $usedClients clients already linked in this submit
     */
    private function refusal(int $dwellingId, int $clientId, array $usedClients): ?string
    {
        if (null === $this->dwellings->repoDwellingQuery($dwellingId)) {
            return DwellingLinkResult::NOT_FOUND;
        }
        if (isset($usedClients[$clientId])) {
            return DwellingLinkResult::CLIENT_TWICE;
        }
        $client = $this->clients->repoClientqueryOrig($clientId);
        if (null === $client) {
            return DwellingLinkResult::NOT_FOUND;
        }
        $has = $client->getDwellingId();
        if (null !== $has && $has > 0) {
            return DwellingLinkResult::CLIENT_HAS_DWELLING;
        }
        if ($this->held->isClaimedByAnother($dwellingId, $clientId)) {
            return DwellingLinkResult::DWELLING_TAKEN;
        }

        return null;
    }
}
