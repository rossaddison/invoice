<?php

declare(strict_types=1);

namespace App\Invoice\InvItem;

use App\Infrastructure\Persistence\InvItem\InvItem;
use Cycle\ORM\Select;
use Cycle\Database\Injection\Parameter;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Data\Cycle\Reader\EntityReader;
use Yiisoft\Data\Cycle\Writer\EntityWriter;

/**
 * @extends Select\Repository<InvItem>
 */
final class InvItemRepository extends Select\Repository implements InvItemRepositoryInterface
{
    /**
     * @param Select<InvItem> $select
     * @param EntityWriter $entityWriter
     */
    public function __construct(Select $select, private readonly EntityWriter $entityWriter)
    {
        parent::__construct($select);
    }

    /**
     * @psalm-return EntityReader<array-key, array|object>
     */
    public function findAllPreloaded(): EntityReader
    {
        $query = $this->select()
                      ->load(['tax_rate','product', 'task', 'inv']);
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
     * @param array|InvItem $invitem
     */
    #[\Override]
    public function save(array|InvItem $invitem): void
    {
        $this->entityWriter->write([$invitem]);
    }

    /**
     * @param array|InvItem $invitem
     */
    public function delete(array|InvItem $invitem): void
    {
        $this->entityWriter->delete([$invitem]);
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
     * @return InvItem|null
     * @psalm-return InvItem|null
     */
    public function repoInvItemquery(int $id): ?InvItem
    {
        $query = $this->select()
                      ->load(['tax_rate','product', 'task', 'inv'])
                      ->where(['id' => $id]);
        return  $query->fetchOne() ?: null;
    }

    /**
     * @param int $inv_id
     * @return EntityReader<array-key, array|object>
     */
    #[\Override]
    public function repoInvItemIdquery(int $inv_id): EntityReader
    {
        $query = $this->select()
                     // ->load(['tax_rate','product', 'task', 'inv'])
                      ->where(['inv_id' => $inv_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * @param int $inv_id
     * @return EntityReader<array-key, array|object>
     */
    public function repoInvquery(int $inv_id): EntityReader
    {
        $query = $this->select()
                      ->load(['tax_rate','product', 'task', 'inv'])
                      ->where(['inv_id' => $inv_id]);
        return $this->prepareDataReader($query);
    }

    /**
     * The existing line for this product on this invoice, if one already
     * exists — used to merge a repeat "add product" action into the
     * existing line's quantity instead of creating a second one.
     *
     * @param int $inv_id
     * @param int $product_id
     * @return InvItem|null
     * @psalm-return InvItem|null
     */
    public function repoInvProductquery(int $inv_id, int $product_id): ?InvItem
    {
        $query = $this->select()
                      ->where(['inv_id' => $inv_id, 'product_id' => $product_id]);
        return $query->fetchOne() ?: null;
    }

    /**
     * @param int $inv_id
     * @return int
     */
    public function repoCount(int $inv_id): int
    {
        return $this->select()
                      ->where(['inv_id' => $inv_id])
                      ->count();
    }

    /**
     * Whether any invoice item was created under VAT registration: the
     * item carries belongs_to_vat_invoice = 1 (see InvItemService).
     */
    public function repoVatItemExists(): bool
    {
        return $this->select()
                      ->where(['belongs_to_vat_invoice' => 1])
                      ->limit(1)
                      ->count() > 0;
    }

    /**
     * @param int $id
     * @return int
     */
    public function repoInvItemCount(int $id): int
    {
        return $this->select()
                      ->where(['id' => $id])
                      ->count();
    }

    /**
     * @param array $item_ids
     * @return EntityReader<array-key, array|object>
     */
    public function findinInvItems(array $item_ids): EntityReader
    {
        // Return empty result if no items are provided to avoid SQL syntax error
        if (empty($item_ids)) {
            return $this->prepareDataReader($this->select()->where('1=0'));
        }

        $query = $this->select()->where(['id' => ['in' => new Parameter($item_ids)]]);
        return $this->prepareDataReader($query);
    }
}
