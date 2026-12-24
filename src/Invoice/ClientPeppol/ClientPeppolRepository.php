<?php

declare(strict_types=1);

namespace App\Invoice\ClientPeppol;

use App\Infrastructure\Persistence\ClientPeppol\ClientPeppol;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<ClientPeppol>
 */
final class ClientPeppolRepository extends Select\Repository implements ClientPeppolRepositoryInterface
{
    /**
     * @param Select<ClientPeppol> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get clientpeppols  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('client');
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

    /**
     * @return Sort
     */
    private function getSort(): Sort
    {
        return Sort::only(['id'])->withOrder(['id' => 'asc']);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|ClientPeppol $clientpeppol
     * @psalm-param ClientPeppol $clientpeppol
     * @throws Throwable
     */
    public function save(array|ClientPeppol $clientpeppol): void
    {
        $this->entityWriter->write([$clientpeppol]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|ClientPeppol $clientpeppol

     * @throws Throwable
     */
    public function delete(array|ClientPeppol $clientpeppol): void
    {
        $this->entityWriter->delete([$clientpeppol]);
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
     * @param int $client_id
     * @psalm-return ClientPeppol|null
     * @return ClientPeppol|null
     */
    public function repoClientPeppolLoadedquery(int $client_id): ?ClientPeppol
    {
        $query = $this->select()
                      ->load('client')
                      ->where(['client_id' => $client_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $id
     * @return int
     */
    public function repoCount(int $id): int
    {
        $query = $this->select()
                      ->where(['id' => $id]);
        return $query->count();
    }

    /**
     * @param int $client_id
     * @return int
     */
    public function repoClientCount(int $client_id): int
    {
        $query = $this->select()
                      ->where(['client_id' => $client_id]);
        return $query->count();
    }

    /**
     * Look up a ClientPeppol record by Peppol endpoint ID and scheme ID.
     * Used by As4InvoiceImportService to resolve an AS4 senderPartyId
     * (format "schemeId:endpointId") to a local client.
     *
     * @psalm-return ClientPeppol|null
     */
    #[\Override]
    public function findByEndpointId(string $endpointId, string $schemeId): ?ClientPeppol
    {
        $query = $this->select()
                      ->load('client')
                      ->where([
                          'endpointid'          => $endpointId,
                          'endpointid_schemeid' => $schemeId,
                      ]);
        return $query->fetchOne() ?: null;
    }
}
