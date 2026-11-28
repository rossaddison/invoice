<?php

declare(strict_types=1);

namespace Tests\Testo\Invoice\Dwelling;

use App\Infrastructure\Persistence\Client\Client;
use App\Infrastructure\Persistence\Dwelling\Dwelling;
use App\Invoice\Client\ClientDwellingRepository;
use App\Invoice\Client\ClientRepository;
use App\Invoice\Dwelling\DwellingClientLinker;
use App\Invoice\Dwelling\DwellingLinkResult;
use App\Invoice\Dwelling\DwellingRepository;
use Testo\Assert;
use Testo\Test;
use Tests\Testo\Support\TypedMock;

/**
 * Linking a generated dwelling to a client is one dwelling per client and one client per dwelling: a client that already
 * holds a dwelling is refused, a dwelling another client holds is refused, a client chosen for two dwellings in one
 * submit keeps only the first, and a refused row never stops the others. Virtual data only.
 */
#[Test]
final class DwellingClientLinkerTest
{
    /** @var array<int, int> client id => dwelling id after the run */
    private array $saved = [];

    /**
     * @param list<int> $dwellings the dwellings that exist
     * @param array<int, ?int> $clients client id => the dwelling the client already holds (null: none); absent = no such client
     * @param array<int, int> $heldBy dwelling id => client id that holds it
     */
    private function linker(array $dwellings, array $clients, array $heldBy = []): DwellingClientLinker
    {
        $this->saved = [];
        $dwellingRepository = TypedMock::of(DwellingRepository::class);
        $dwellingRepository->shouldReceive('repoDwellingQuery')->andReturnUsing(
            static function (int $id) use ($dwellings): ?Dwelling {
                if (!in_array($id, $dwellings, true)) {
                    return null;
                }
                $dwelling = new Dwelling();
                $dwelling->setId($id);

                return $dwelling;
            },
        );
        $clientRepository = TypedMock::of(ClientRepository::class);
        $clientRepository->shouldReceive('repoClientqueryOrig')->andReturnUsing(
            static function (int $id) use ($clients): ?Client {
                if (!array_key_exists($id, $clients)) {
                    return null;
                }
                $client = new Client();
                $client->setId($id);
                $client->setDwellingId($clients[$id]);

                return $client;
            },
        );
        $clientRepository->shouldReceive('save')->andReturnUsing(function (Client $client): void {
            $this->saved[$client->reqId()] = (int) $client->getDwellingId();
        });
        $held = TypedMock::of(ClientDwellingRepository::class);
        $held->shouldReceive('isClaimedByAnother')->andReturnUsing(
            static fn (int $dwellingId, ?int $clientId): bool => isset($heldBy[$dwellingId]) && $heldBy[$dwellingId] !== $clientId,
        );

        return new DwellingClientLinker($dwellingRepository, $clientRepository, $held);
    }

    public function aFreeClientIsLinkedToAFreeDwelling(): void
    {
        $result = $this->linker([10, 11], [1 => null, 2 => null])->link([10 => 1, 11 => 2]);

        Assert::same($result->linked, [10 => 1, 11 => 2]);
        Assert::same($result->refused, []);
        Assert::same($this->saved, [1 => 10, 2 => 11]);
    }

    public function aRowWithNoClientIsSkipped(): void
    {
        $result = $this->linker([10, 11], [1 => null])->link([10 => 0, 11 => 1]);

        Assert::same($result->linked, [11 => 1]);
        Assert::same($result->refused, []);
    }

    public function aClientThatAlreadyHoldsADwellingIsRefused(): void
    {
        $result = $this->linker([10], [1 => 99])->link([10 => 1]);

        Assert::same($result->refused, [10 => DwellingLinkResult::CLIENT_HAS_DWELLING]);
        Assert::same($this->saved, []);
    }

    public function aDwellingAnotherClientHoldsIsRefused(): void
    {
        $result = $this->linker([10], [1 => null, 2 => 10], [10 => 2])->link([10 => 1]);

        Assert::same($result->refused, [10 => DwellingLinkResult::DWELLING_TAKEN]);
        Assert::same($this->saved, []);
    }

    public function theSameClientChosenTwiceKeepsOnlyTheFirstRow(): void
    {
        $result = $this->linker([10, 11], [1 => null])->link([10 => 1, 11 => 1]);

        Assert::same($result->linked, [10 => 1]);
        Assert::same($result->refused, [11 => DwellingLinkResult::CLIENT_TWICE]);
        Assert::same($this->saved, [1 => 10]);
    }

    public function aDwellingOrClientThatDoesNotExistIsRefused(): void
    {
        $result = $this->linker([10], [1 => null])->link([77 => 1, 10 => 5]);

        Assert::same($result->refused, [77 => DwellingLinkResult::NOT_FOUND, 10 => DwellingLinkResult::NOT_FOUND]);
        Assert::same($this->saved, []);
    }

    public function aRefusedRowDoesNotStopTheOthers(): void
    {
        $result = $this->linker([10, 11, 12], [1 => 99, 2 => null, 3 => null], [12 => 5])
            ->link([10 => 1, 11 => 2, 12 => 3]);

        Assert::same($result->linked, [11 => 2]);
        Assert::same($result->refused, [
            10 => DwellingLinkResult::CLIENT_HAS_DWELLING,
            12 => DwellingLinkResult::DWELLING_TAKEN,
        ]);
        Assert::same($this->saved, [2 => 11]);
    }
}
