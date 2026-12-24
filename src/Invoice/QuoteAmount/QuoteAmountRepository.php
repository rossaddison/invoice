<?php

declare(strict_types=1);

namespace App\Invoice\QuoteAmount;

use App\Infrastructure\Persistence\QuoteAmount\QuoteAmount;
use App\Invoice\Helpers\DateHelper;
use App\Invoice\Quote\QuoteRepository as QR;
use App\Invoice\Setting\SettingRepository as SR;
use Cycle\ORM\Select;
use Throwable;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Translator\TranslatorInterface as Translator;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<QuoteAmount>
 */
final class QuoteAmountRepository extends Select\Repository
{
    /**
     * @param Select<QuoteAmount> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * Get quoteamounts  without filter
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
     * @param array|QuoteAmount $quoteamount
     * @throws Throwable
     */
    public function save(array|QuoteAmount $quoteamount): void
    {
        $this->entityWriter->write([$quoteamount]);
    }

    /**
     * Related logic: see Reader/ReadableDataInterface|InvalidArgumentException
     * @param array|QuoteAmount $quoteamount
     * @throws Throwable
     */
    public function delete(array|QuoteAmount $quoteamount): void
    {
        $this->entityWriter->delete([$quoteamount]);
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
     * @param int $quote_id
     */
    public function repoQuoteAmountCount(int $quote_id): int
    {
        return $this->select()
                      ->where(['quote_id' => $quote_id])
                      ->count();
    }

    /**
     * @return QuoteAmount|null
     *
     * @psalm-return QuoteAmount|null
     */
    public function repoQuoteAmountqueryTest(int $quote_id): ?QuoteAmount
    {
        $query = $this->select()
                      ->load('quote')
                      ->where(['quote_id' => $quote_id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $quote_id
     *
     * @return QuoteAmount|null
     *
     * @psalm-return QuoteAmount|null
     */
    public function repoQuoteAmountquery(int $quote_id): ?QuoteAmount
    {
        return $this->repoQuoteAmountqueryTest($quote_id);
    }

    /**
     * @param int $quote_id
     *
     * @return QuoteAmount|null
     *
     * @psalm-return QuoteAmount|null
     */
    public function repoQuotequery(int $quote_id): ?QuoteAmount
    {
        return $this->repoQuoteAmountqueryTest($quote_id);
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
                      ->load('quote')
                      ->where(['quote.status_id' => $key])
                      ->andWhere('quote.date_created', '>=', $datehelper->dateFromMysqlWithoutStyle($lowerValue))
                      ->andWhere('quote.date_created', '<=', $datehelper->dateFromMysqlWithoutStyle($upperValue));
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
                      ->load('quote')
                      ->where(['quote.status_id' => $key])
                      ->andWhere('quote.date_created', '>=', $datehelper->dateFromMysqlWithoutStyle($lower))
                      ->andWhere('quote.date_created', '<=', $datehelper->dateFromMysqlWithoutStyle($upper))
                      ->count();
    }

    /**
     * @param QR $qR
     * @param SR $sR
     * @param Translator $translator
     * @param string $period
     * @return array
     */
    public function getStatusTotals(QR $qR, SR $sR, Translator $translator, string $period): array
    {
        $return = [];
        // $period eg. this-month, last-month derived from $sR->getSetting('invoice or quote_overview_period')
        $range = $sR->range($period);
        /**
         * @var int $key
         * @var array $status
         */
        foreach ($qR->getStatuses($translator) as $key => $status) {
            $status_specific_quotes = $this->repoStatusTotals($key, $range, $sR);
            /** @var float $total */
            $total = 0.00;
            /** @var QuoteAmount $quote_amount */
            foreach ($status_specific_quotes as $quote_amount) {
                $total = $total + (float) $quote_amount->getTotal();
            }
            $return[$key] = [
                'quote_status_id' => $key,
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
