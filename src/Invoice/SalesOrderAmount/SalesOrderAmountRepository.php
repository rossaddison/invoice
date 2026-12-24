<?php

declare(strict_types=1);

namespace App\Invoice\SalesOrderAmount;

use App\Infrastructure\Persistence\SalesOrderAmount\SalesOrderAmount;
use App\Invoice\Helpers\DateHelper;
use App\Invoice\SalesOrder\SalesOrderRepository as SOR;
use App\Invoice\Setting\SettingRepository as SR;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Translator\TranslatorInterface as Translator;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<SalesOrderAmount>
 */
final class SalesOrderAmountRepository extends Select\Repository
{
    /**
     * @param Select<SalesOrderAmount> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get poamounts  without filter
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
     * @param array|SalesOrderAmount $soamount
     * @throws Throwable
     */
    public function save(array|SalesOrderAmount $soamount): void
    {
        $this->entityWriter->write([$soamount]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|SalesOrderAmount $soamount
     * @throws Throwable
     */
    public function delete(array|SalesOrderAmount $soamount): void
    {
        $this->entityWriter->delete([$soamount]);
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

    public function repoSalesOrderAmountCount(int $sales_order_id): int
    {
        return $this->select()
                      ->where(['sales_order_id' => $sales_order_id])
                      ->count();
    }

    /**
     * @return SalesOrderAmount|null
     *
     * @psalm-return SalesOrderAmount|null
     */
    public function repoSalesOrderAmountqueryTest(int $sales_order_id): ?SalesOrderAmount
    {
        $query = $this->select()
                      ->load('sales_order')
                      ->where(['sales_order_id' => $sales_order_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $sales_order_id
     *
     * @return SalesOrderAmount|null
     *
     * @psalm-return SalesOrderAmount|null
     */
    public function repoSoquery(int $sales_order_id): ?SalesOrderAmount
    {
        return $this->repoSalesOrderAmountqueryTest($sales_order_id);
    }

    /**
     * @param int $sales_order_id
     *
     * @return SalesOrderAmount|null
     *
     * @psalm-return SalesOrderAmount|null
     */
    public function repoSalesOrderquery(int $sales_order_id): ?SalesOrderAmount
    {
        return $this->repoSalesOrderAmountqueryTest($sales_order_id);
    }

    /**
     * @param int $key
     * @param array $range
     * @param SR $sR
     * @return EntityReader<array-key, array|object>
     */
    public function repoStatusTotals(int $key, array $range, SR $sR): EntityReader
    {
        $datehelper = new DateHelper($sR);
        /** @var \DateTimeImmutable $lowerValue */
        $lowerValue = $range['lower'];
        /** @var \DateTimeImmutable $upperValue */
        $upperValue = $range['upper'];
        $query = $this->select()
                      ->where(['sales_order.status_id' => $key])
                      ->andWhere('sales_order.date_created', '>=', $datehelper->dateFromMysqlWithoutStyle($lowerValue))
                      ->andWhere('sales_order.date_created', '<=', $datehelper->dateFromMysqlWithoutStyle($upperValue));
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $key
     * @param array $range
     * @param SR $sR
     * @return int
     */
    public function repoStatusTotalsNumTotal(int $key, array $range, SR $sR): int
    {
        $datehelper = new DateHelper($sR);
        /** @var \DateTimeImmutable $lower */
        $lower = $range['lower'];
        /** @var \DateTimeImmutable $upper */
        $upper = $range['upper'];
        return $this->select()
                      ->load('sales_order')
                      ->where(['sales_order.status_id' => $key])
                      ->andWhere('sales_order.date_created', '>=', $datehelper->dateFromMysqlWithoutStyle($lower))
                      ->andWhere('sales_order.date_created', '<=', $datehelper->dateFromMysqlWithoutStyle($upper))
                      ->count();
    }

    /**
     * @param SOR $soR
     * @param SR $sR
     * @param Translator $translator
     * @param string $period
     * @return array
     */
    public function getStatusTotals(SOR $soR, SR $sR, Translator $translator, string $period): array
    {
        $return = [];
        // $period eg. this-month, last-month derived from $sR->getSetting('invoice or so_overview_period')
        $range = $sR->range($period);
        /**
         * @var int $key
         * @var array $status
         */
        foreach ($soR->getStatuses($translator) as $key => $status) {
            $status_specific_sos = $this->repoStatusTotals($key, $range, $sR);
            /** @var float $total */
            $total = 0.00;
            /** @var SalesOrderAmount $so_amount */
            foreach ($status_specific_sos as $so_amount) {
                $total = $total + (float) $so_amount->getTotal();
            }
            $return[$key] = [
                'sales_order_status_id' => $key,
                'class' => $status['class'],
                'label' => $status['label'],
                'href' => (string) $status['href'],
                'sum_total' => $total,
                'num_total' => $this->repoStatusTotalsNumTotal($key, $range, $sR) ?: 0,
            ];
        }
        return $return;
    }
}
