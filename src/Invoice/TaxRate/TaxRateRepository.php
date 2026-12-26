<?php

declare(strict_types=1);

namespace App\Invoice\TaxRate;

use App\Infrastructure\Persistence\TaxRate\TaxRate;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<TaxRate>
 */
final class TaxRateRepository extends Select\Repository
{
    /**
     * @param Select<TaxRate> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get taxRates without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select();
        return $this->prepareDataReader($query);
    }

    /**
     * The lowest-id TaxRate record, used as a pragmatic fallback by flows
     * (e.g. HomeCare signup) that must auto-create a Product with no admin
     * present to pick a tax rate.
     *
     * @return TaxRate|null
     *
     * @psalm-return TaxRate|null
     */
    public function repoFirstByIdQuery(): ?TaxRate
    {
        $query = $this->select()->orderBy(['id' => 'asc']);
        return $query->fetchOne() ?: null;
    }

    /**
     * The rate marked as the default, or the lowest-id rate when none is.
     */
    public function repoDefaultOrFirstQuery(): ?TaxRate
    {
        $default = $this->select()
            ->where(['tax_rate_default' => true])
            ->orderBy(['id' => 'asc'])
            ->fetchOne();
        return $default ?: $this->repoFirstByIdQuery();
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|TaxRate $taxRate
     * @throws Throwable
     */
    public function save(array|TaxRate $taxRate): void
    {
        $this->entityWriter->write([$taxRate]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|TaxRate $taxRate
     * @throws Throwable
     */
    public function delete(array|TaxRate $taxRate): void
    {
        $this->entityWriter->delete([$taxRate]);
    }

    /**
     * @param Select<object> $query
     * @return EntityReader<array-key, array|object>
     */
    private function prepareDataReader(Select $query): EntityReader
    {
        return (new EntityReader($query))->withSort(
            Sort::only(['id', 'tax_rate_name'])
                ->withOrder(['tax_rate_name' => 'asc']),
        );
    }

    /**
     * @param int $tax_rate_id
     * @return TaxRate|null
     */
    public function repoTaxRatequery(int $tax_rate_id): ?TaxRate
    {
        $query = $this
            ->select()
            ->where(['id' => $tax_rate_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param string $tax_rate_name
     * @return TaxRate|null
     */
    public function withName(string $tax_rate_name): ?TaxRate
    {
        $query = $this
            ->select()
            ->where(['tax_rate_name' => $tax_rate_name]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $tax_rate_id
     * @return int
     */
    public function repoCount(int $tax_rate_id): int
    {
        return $this->select()
                      ->where(['id' => $tax_rate_id])
                      ->count();
    }

    /**
     * @return int
     */
    public function repoCountAll(): int
    {
        return $this->select()
                         ->count();
    }

    /**
     * @return array
     */
    public function optionsDataTaxRates(): array
    {
        $taxRates = $this->findAllPreloaded();
        $optionsDataTaxRates = [];
        /**
         * @var TaxRate $taxRate
         */
        foreach ($taxRates as $taxRate) {
            $taxRateId = $taxRate->reqId();
            $optionsDataTaxRates[$taxRateId] = ($taxRate->getTaxRateName() ?? '')
                . '  '
                . (string) ($taxRate->getTaxRatePercent() ?? '');

        }
        return $optionsDataTaxRates;
    }
}
