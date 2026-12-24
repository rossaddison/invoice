<?php

declare(strict_types=1);

namespace App\Invoice\AllowanceCharge;

use App\Infrastructure\Persistence\AllowanceCharge\AllowanceCharge;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<AllowanceCharge>
 */
final class AllowanceChargeRepository extends Select\Repository
{
    /**
     * @param Select<AllowanceCharge> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter, private readonly TranslatorInterface $translator)
    {
        parent::__construct($select);
    }

    /**
     * Get allowanceCharges  without filter
     *
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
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
     * @param AllowanceCharge|array $allowanceCharge
     * @psalm-param AllowanceCharge $allowanceCharge
     * @throws Throwable
     */
    public function save(array|AllowanceCharge $allowanceCharge): void
    {
        $this->entityWriter->write([$allowanceCharge]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param AllowanceCharge|array $allowanceCharge

     * @throws Throwable
     */
    public function delete(array|AllowanceCharge $allowanceCharge): void
    {
        $this->entityWriter->delete([$allowanceCharge]);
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
     * @psalm-return AllowanceCharge|null
     * @return AllowanceCharge|null
     */
    public function repoAllowanceChargequery(int $id): ?AllowanceCharge
    {
        $query = $this->select()
                      ->load('tax_rate')
                      ->where(['id' => $id]);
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

    public function optionsDataAllowanceCharges(): array
    {
        $optionsDataAllowanceCharges = [];
        $allowanceCharges = $this->findAllPreloaded();
        /**
         * @var AllowanceCharge $allowanceCharge
         */
        foreach ($allowanceCharges as $allowanceCharge) {
            $key = $allowanceCharge->reqId();
            if ($key) {
                $label = $allowanceCharge->getIdentifier()
                    ? $this->translator->translate('allowance.or.charge.charge')
                    : $this->translator->translate('allowance.or.charge.allowance');
                $optionsDataAllowanceCharges[$key] = $label
                    . '  ' . $allowanceCharge->getReasonCode()
                    . ' '
                    . $allowanceCharge->getReason();
            }
        }
        return $optionsDataAllowanceCharges;
    }

    /**
     * @return array<int, array{mfn: int, base: int}>
     */
    public function acTemplateDataForJs(): array
    {
        $map = [];
        $allowanceCharges = $this->findAllPreloaded();
        /** @var AllowanceCharge $allowanceCharge */
        foreach ($allowanceCharges as $allowanceCharge) {
            $key = $allowanceCharge->reqId();
            if ($key) {
                $map[$key] = [
                    'mfn'  => $allowanceCharge->getMultiplierFactorNumeric(),
                    'base' => $allowanceCharge->getBaseAmount(),
                ];
            }
        }
        return $map;
    }
}
