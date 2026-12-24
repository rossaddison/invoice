<?php

declare(strict_types=1);

namespace App\Invoice\InvTaxRate;

use App\Infrastructure\Persistence\InvTaxRate\InvTaxRate;
use Cycle\ORM\Select;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<InvTaxRate>
 */
final class InvTaxRateRepository extends Select\Repository
{
    /**
     * @param Select<InvTaxRate> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get invtaxrates  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load('inv')
                      ->load('tax_rate');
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
     * @param array|InvTaxRate $invtaxrate
     * @throwable
     */
    public function save(array|InvTaxRate $invtaxrate): void
    {
        $this->entityWriter->write([$invtaxrate]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|InvTaxRate $invtaxrate
     * @throwable
     */
    public function delete(array|InvTaxRate $invtaxrate): void
    {
        $this->entityWriter->delete([$invtaxrate]);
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

    //find all inv tax rates assigned to specific inv. Normally only one but just in case more than one assigned
    //used in inv/view to determine if a 'one-off'  inv tax rate acquired from tax rates is to be applied to the inv
    //inv tax rates are children of their parent tax rate and are normally used when all products use the same tax rate ie. no item tax

    /**
     * @param int $inv_id
     */
    public function repoCount(int $inv_id): int
    {
        return $this->select()
                      ->where(['inv_id' => $inv_id])
                      ->count();
    }

    /**
     * @param int $id
     * @return InvTaxRate|null
     */
    public function repoInvTaxRatequery(int $id): ?InvTaxRate
    {
        $query = $this->select()
                      ->load('inv')
                      ->load('tax_rate')
                      ->where(['id' => $id]);
        return  $query->fetchOne();
    }

    // find all inv tax rates used for a specific inv normally to apply include_item_tax
    // (see function calculateInvTaxes in NumberHelper
    // load 'tax rate' so that we can use tax_rate_id through the BelongTo relation in the Entity
    // to access the parent tax rate table's percent name and percentage
    // which we will use in inv/view
    /** @return EntityReader<array-key, array|object> */
    public function repoInvquery(int $inv_id): EntityReader
    {
        $query = $this->select()->load('tax_rate')->where(['inv_id' => $inv_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $tax_rate_id
     * @return InvTaxRate|null
     */
    public function repoTaxRatequery(int $tax_rate_id): ?InvTaxRate
    {
        $query = $this->select()->load('tax_rate')->where(['tax_rate_id' => $tax_rate_id]);
        return  $query->fetchOne();
    }

    /**
     * @param int $inv_id
     * @return EntityReader<array-key, array|object>
     */
    public function repoGetInvTaxRateAmounts(int $inv_id): EntityReader
    {
        $query = $this->select()
                      ->where(['inv_id' => $inv_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $inv_id
     * @return float
     */
    public function repoUpdateInvTaxTotal(int $inv_id): float
    {
        $getTaxRateAmounts = $this->repoGetInvTaxRateAmounts($inv_id);
        $total = 0.00;
        /** @var array $item */
        foreach ($getTaxRateAmounts as $item) {
            /**
             * @var string $key
             * @var float $value
             */
            foreach ($item as $key => $value) {
                if ($key === 'inv_tax_rate_amount') {
                    $total += $value;
                }
            }
        }
        return $total;
    }
}
