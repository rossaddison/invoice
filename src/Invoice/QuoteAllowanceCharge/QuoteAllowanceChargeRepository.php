<?php

declare(strict_types=1);

namespace App\Invoice\QuoteAllowanceCharge;

use App\Infrastructure\Persistence\QuoteAllowanceCharge\QuoteAllowanceCharge;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<QuoteAllowanceCharge>
 */
final class QuoteAllowanceChargeRepository extends Select\Repository
{
    /**
     * @param Select<QuoteAllowanceCharge> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get quoteallowancecharges  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge');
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
     * @param array|QuoteAllowanceCharge $quoteallowancecharge
     * @psalm-param QuoteAllowanceCharge $quoteallowancecharge
     * @throws Throwable
     */
    public function save(array|QuoteAllowanceCharge $quoteallowancecharge): void
    {
        $this->entityWriter->write([$quoteallowancecharge]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|QuoteAllowanceCharge $quoteallowancecharge

     * @throws Throwable
     */
    public function delete(array|QuoteAllowanceCharge $quoteallowancecharge): void
    {
        $this->entityWriter->delete([$quoteallowancecharge]);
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
     * @psalm-return QuoteAllowanceCharge|null
     * @return QuoteAllowanceCharge|null
     */
    public function repoQuoteAllowanceChargeLoadedquery(int $id): ?QuoteAllowanceCharge
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param string $quoteNumber
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoQuoteNumberQuery(string $quoteNumber): EntityReader
    {
        $query = $this->select()
                      ->load('quote')
                      ->where(['quote.number' => $quoteNumber]);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function repoReasonCodeQuery(string $reasonCode): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['allowance_charge.reason_code' => $reasonCode]);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function repoReasonQuery(string $reason): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['allowance_charge.reason' => $reason]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $quote_id
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function repoACQquery(int $quote_id): EntityReader
    {
        $query = $this->select()
                      ->load('allowance_charge')
                      ->where(['quote_id' => $quote_id]);
        return $this->prepareDataReader($query);
    }

    public function getPackHandleShipTotal(int $quote_id): array
    {
        $all = $this->repoACQquery($quote_id);
        $totalAmount = 0.00;
        $totalTax = 0.00;
        /**
         * @var QuoteAllowanceCharge $each
         */
        foreach ($all as $each) {
            $amount  = $each->getAmount();
            $tax = $each->getVatOrTax();
            if ($each->getAllowanceCharge()?->getIdentifier()) {
                $totalAmount += (float) $amount;
                $totalTax += (float) $tax;

            } else {
                $totalAmount -= (float) $amount;
                $totalTax -= (float) $tax;
            }
        }
        return ['totalAmount' => $totalAmount, 'totalTax' => $totalTax];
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

    public function repoACQCount(int $quote_id): int
    {
        $query = $this->select()
                      ->where(['quote_id' => $quote_id]);
        return $query->count();
    }
}
