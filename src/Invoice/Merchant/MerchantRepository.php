<?php

declare(strict_types=1);

namespace App\Invoice\Merchant;

use App\Infrastructure\Persistence\Merchant\Merchant;
// Cycle
use Cycle\Database\Injection\Parameter;
use Cycle\ORM\Select;
// Yiisoft
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;
use Throwable;

/**
 * @extends Select\Repository<Merchant>
 */
final class MerchantRepository extends Select\Repository
{
    /**
     * @param Select<Merchant> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get merchants  without filter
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
     * @param array|Merchant $merchant
     * @throws Throwable
     */
    public function save(array|Merchant $merchant): void
    {
        $this->entityWriter->write([$merchant]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|Merchant $merchant
     * @throws Throwable
     */
    public function delete(array|Merchant $merchant): void
    {
        $this->entityWriter->delete([$merchant]);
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
     * @return Merchant|null
     *
     * @psalm-return Merchant|null
     */
    public function repoMerchantquery(int $id): ?Merchant
    {
        $query = $this->select()->load('inv')
                                ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * Retrieve all the merchants that relate to this invoice id
     * @param string $invNumber
     *
     * @psalm-return EntityReader<array-key, array<array-key, mixed>|object>
     */
    public function repoMerchantInvNumberquery(string $invNumber): EntityReader
    {
        $query = $this->select()
                      ->where(['inv.number' => $invNumber]);
        return   $this->prepareDataReader($query);
    }

    /**
     * Retrieve all the merchants that relate to this invoice id
     * @param string $paymentProvider
     *
     * @psalm-return EntityReader<array-key, array<array-key, mixed>|object>
     */
    public function repoMerchantPaymentProviderquery(string $paymentProvider): EntityReader
    {
        $query = $this->select()
                      ->where(['driver' => $paymentProvider]);
        return   $this->prepareDataReader($query);
    }

    /**
     * The most recent successful online-payment audit record for this
     * invoice and gateway driver, used to look up the provider transaction
     * reference a refund must be issued against.
     */
    public function repoMerchantLatestSuccessfulByInvIdAndDriver(int $invId, string $driver): ?Merchant
    {
        $query = $this->select()
                      ->where(['inv_id' => $invId])
                      ->andWhere(['driver' => $driver])
                      ->andWhere(['successful' => true])
                      ->orderBy('id', 'DESC');
        return $query->fetchOne() ?: null;
    }

    /**
     * The most recent successful online-payment audit record for this driver
     * whose provider reference matches, e.g. a Stripe PaymentIntent id taken
     * from a refund webhook.
     */
    public function repoMerchantLatestSuccessfulByProviderReference(string $providerReference, string $driver): ?Merchant
    {
        $query = $this->select()
                      ->where(['provider_reference' => $providerReference])
                      ->andWhere(['driver' => $driver])
                      ->andWhere(['successful' => true])
                      ->orderBy('id', 'DESC');
        return $query->fetchOne() ?: null;
    }

    /** @return EntityReader<array-key, array|object> */
    public function repoMerchantInvNumberWithPaymentProvider(string $invNumber, string $invPaymentProvider): EntityReader
    {
        $query = $this->select()
                      ->where(['inv.number' => $invNumber])
                      ->andWhere(['driver' => $invPaymentProvider]);
        return   $this->prepareDataReader($query);
    }

    // Find all merchant responses associated with a user's clients ie. their client list / client_id_array

    /**
     * Get payments  with filter
     *
     * @param array $client_id_array
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findOneUserManyClientsMerchantResponses(array $client_id_array): EntityReader
    {
        $query = $this->select()
                      ->load('inv')
                      ->where(['inv.client_id' => ['in' => new Parameter($client_id_array)]]);
        return   $this->prepareDataReader($query);
    }
}
