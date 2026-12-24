<?php

declare(strict_types=1);

namespace App\Invoice\Inv\Trait;

use App\Infrastructure\Persistence\Inv\Inv;
use Cycle\Database\Injection\Parameter;
use Yiisoft\Data\Cycle\Reader\EntityReader;

trait InvFilterTrait
{
    /** @return EntityReader<array-key, array|object> */
    public function filterInvNumber(string $invNumber): EntityReader
    {
        $select = $this->select();
        $query = $select
            ->where(['number' => ltrim(rtrim($invNumber))])
            ->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }

    /**
     * The ids of the invoices whose number starts with $creditInvNumber: the parents a credit note is looked up by.
     * Only names candidate ids; a caller must still limit the credit notes it returns to what its user may see.
     *
     * @return list<string>
     */
    private function creditParentIds(string $creditInvNumber): array
    {
        $trimmed = ltrim(rtrim($creditInvNumber));
        $parentInvs = $this->select()
                           ->where('number', 'like', $trimmed . '%')
                           ->where('deleted_at', null)
                           ->fetchAll();
        $parentIds = [];
        foreach ($parentInvs as $parentInv) {
            $parentIds[] = (string) $parentInv->reqId();
        }
        return $parentIds;
    }

    /** @return EntityReader<array-key, array|object> */
    public function filterCreditInvNumber(string $creditInvNumber): EntityReader
    {
        $select = $this->select();
        $parentIds = $this->creditParentIds($creditInvNumber);
        $query = $parentIds === []
            ? $select->where(['id' => '0'])->where('deleted_at', null)
            : $select->where(['creditinvoice_parent_id' =>
                ['in' => new Parameter($parentIds)]])->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function filterFamilyName(string $invFamilyName): EntityReader
    {
        $trimmed = ltrim(rtrim($invFamilyName));
        $ids = [];
        /** @var Inv $inv */
        foreach ($this->findAllPreloaded() as $inv) {
            if ($inv->getFirstItemFamilyName() === $trimmed) {
                $ids[] = (string) $inv->reqId();
            }
        }
        $query = $ids === []
            ? $this->select()->where(['id' => '0'])->where('deleted_at', null)
            : $this->select()->where(['id' => ['in' => new Parameter($ids)]])->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function filterInvAmountTotal(float $invAmountTotal): EntityReader
    {
        $select = $this->select();
        $query = $select
                 ->load('invAmount')
                 ->where('invAmount.total', 'like', $invAmountTotal . '%')
                 ->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function filterInvAmountPaid(float $invAmountPaid): EntityReader
    {
        $select = $this->select();
        $query = $select
                 ->load('invAmount')
                 ->where('invAmount.paid', 'like', $invAmountPaid . '%')
                 ->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function filterInvAmountBalance(float $invAmountBalance): EntityReader
    {
        $select = $this->select();
        $query = $select
                 ->load('invAmount')
                 ->where('invAmount.balance', 'like', $invAmountBalance . '%')
                 ->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function filterInvNumberAndInvAmountTotal(
        string $invNumber,
        float $invAmountTotal
    ): EntityReader {
        $select = $this->select();
        $query = $select
                 ->load('invAmount')
                 ->where(['number' => $invNumber])
                 ->andWhere(['invAmount.total' => $invAmountTotal])
                 ->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function filterGuestClientIdNotDraft(int $clientId): EntityReader
    {
        $query = $this->select()
                       ->load(['client'])
                       ->where(['client.id' => $clientId])
                       ->andWhere(['status_id' => ['in' =>
                            new Parameter([2,3,4,5,6,7,8,9,10,11,12,13])]])
                       ->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function filterClient(string $clientId): EntityReader
    {
        $query = $this->select()
                       ->load(['client'])
                       ->where(['client.id' => (int) $clientId])
                       ->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function filterClientGroup(string $clientGroup): EntityReader
    {
        $select = $this->select()
                       ->load(['client']);
        $query = $select->where([
            'client.client_group' => ltrim(rtrim($clientGroup))])
            ->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function filterClientAddress1(string $clientAddress1): EntityReader
    {
        $select = $this->select()
                       ->load(['client']);
        $query = $select->where(
            'client.client_address_1',
            'like',
            ltrim(rtrim($clientAddress1)) . '%'
        )
            ->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }

    /** @return EntityReader<array-key, array|object> */
    public function filterDateCreatedLike(string $format, string $dateCreated): EntityReader
    {
        $select = $this->select();
        $dateTimeImmutable =
                \DateTimeImmutable::createFromFormat($format, $dateCreated);
        $query = $select->where(
            'date_created',
            'like',
            $dateTimeImmutable instanceof \DateTimeImmutable
                                ? $dateTimeImmutable->format('Y-m') . '%' : '',
        )->where('deleted_at', null);
        return $this->prepareDataReader($query);
    }
}
